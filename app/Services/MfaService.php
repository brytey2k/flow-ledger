<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Landlord\User as LandlordUser;
use App\Models\Tenant\User as TenantUser;
use App\Notifications\TwoStepResetNotification;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;
use Throwable;

/**
 * Two-step verification with an authenticator app (TOTP) and single-use recovery codes, for sys-admins and workspace
 * users who sign in with a password. Ported from Steward and biz-soft (itself from IAM's enrolment and verification services):
 *  - a code is accepted once: the step it matched is stored and only later steps pass afterwards (replay);
 *  - accepting a code or a recovery code is a conditional update, so two concurrent requests cannot both spend it.
 */
class MfaService
{
    /** Recovery codes avoid letters and digits that read alike (0/O, 1/I/L). */
    private const string RECOVERY_ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    public function __construct(private readonly Google2FA $google2fa) {}

    /**
     * Starts (or resumes) enrolment: a fresh secret, unconfirmed until a code from it is entered. Refreshing the page
     * keeps the same secret, so a code from an app that has already scanned it still confirms.
     *
     * @param LandlordUser|TenantUser $user
     *
     * @return array{secret: string, qrSvg: string}
     */
    public function beginEnrolment(LandlordUser|TenantUser $user): array
    {
        if ($user->hasMfaEnabled()) {
            throw new \LogicException('Two-step verification is already on for this account.');
        }

        $secret = $user->mfa_secret;
        if (! is_string($secret) || $secret === '') {
            $secret = $this->google2fa->generateSecretKey(32);
            $user->forceFill(['mfa_secret' => $secret, 'mfa_confirmed_at' => null, 'mfa_last_used_step' => null])->saveQuietly();
        }

        return ['secret' => $secret, 'qrSvg' => $this->qrSvg($this->otpauthUri($user, $secret))];
    }

    /**
     * Turns two-step verification on once a code from the new secret checks out.
     *
     * @param LandlordUser|TenantUser $user
     * @param string $code
     *
     * @return list<string>|null The recovery codes, to show once; null when the code is wrong
     */
    public function confirmEnrolment(LandlordUser|TenantUser $user, string $code): array|null
    {
        if ($user->hasMfaEnabled() || ! is_string($user->mfa_secret) || ! $this->acceptCode($user, $code)) {
            return null;
        }

        return DB::connection($user->getConnectionName())->transaction(function () use ($user): array {
            $user->forceFill(['mfa_confirmed_at' => now()])->saveQuietly();
            $codes = $this->replaceRecoveryCodes($user);
            $this->audit($user, 'enabled');

            return $codes;
        });
    }

    /** Whether the code is a current one from the user's authenticator app (each code works once). */
    public function verify(LandlordUser|TenantUser $user, string $code): bool
    {
        return $user->hasMfaEnabled() && $this->acceptCode($user, $code);
    }

    /** Whether the code is one of the user's unused recovery codes; it is used up if so. */
    public function useRecoveryCode(LandlordUser|TenantUser $user, string $code): bool
    {
        $normalised = self::normaliseRecoveryCode($code);
        if (! $user->hasMfaEnabled() || strlen($normalised) !== 8) {
            return false;
        }

        foreach ($user->mfaRecoveryCodes()->whereNull('used_at')->get(['id', 'code_hash']) as $recoveryCode) {
            $hash = $recoveryCode->getAttribute('code_hash');
            if (! is_string($hash) || ! Hash::check($normalised, $hash)) {
                continue;
            }

            $spent = $user->mfaRecoveryCodes()->whereKey($recoveryCode->getKey())->whereNull('used_at')->toBase()->update(['used_at' => now()]) === 1;
            if ($spent) {
                $this->audit($user, 'recovery_code_used', ['remaining' => $this->remainingRecoveryCodes($user)]);
            }

            return $spent;
        }

        return false;
    }

    /** @return list<string> A new set of recovery codes, to show once; earlier ones stop working */
    public function regenerateRecoveryCodes(LandlordUser|TenantUser $user): array
    {
        if (! $user->hasMfaEnabled()) {
            throw new \LogicException('Turn on two-step verification before creating recovery codes.');
        }

        return DB::connection($user->getConnectionName())->transaction(function () use ($user): array {
            $codes = $this->replaceRecoveryCodes($user);
            $this->audit($user, 'recovery_codes_regenerated');

            return $codes;
        });
    }

    public function remainingRecoveryCodes(LandlordUser|TenantUser $user): int
    {
        return $user->mfaRecoveryCodes()->whereNull('used_at')->count();
    }

    /**
     * Turns two-step verification off: the secret and recovery codes are deleted. A reset is someone else doing it for
     * a user who lost their device: a workspace admin as $by, or with $reset a sys-admin through the console ($resetVia
     * "support") or someone with server access through landlord:reset-mfa or tenant:reset-mfa ($resetVia "server").
     * The user is emailed about a reset, so a reset they did not ask for does not go unnoticed.
     *
     * @param LandlordUser|TenantUser $user
     * @param LandlordUser|TenantUser|null|null $by
     * @param bool $reset
     * @param 'support'|'server' $resetVia
     */
    public function disable(LandlordUser|TenantUser $user, LandlordUser|TenantUser|null $by = null, bool $reset = false, string $resetVia = 'support'): void
    {
        $reset = $reset || $by !== null;
        $properties = match (true) {
            $by !== null => ['reset_by' => $by->getKey()],
            $reset => ['reset_via' => $user instanceof TenantUser ? $resetVia : 'server'],
            default => [],
        };

        DB::connection($user->getConnectionName())->transaction(function () use ($user, $by, $reset, $properties): void {
            $user->mfaRecoveryCodes()->delete();
            $user->forceFill(['mfa_secret' => null, 'mfa_confirmed_at' => null, 'mfa_last_used_step' => null])->saveQuietly();
            $this->audit($user, $reset ? 'reset' : 'disabled', $properties, $by);
        });

        if ($reset) {
            $this->notifyOfReset($user, $by instanceof TenantUser ? $by : null);
        }
    }

    /**
     * Accepts a code from the secret only for a later 30-second step than the last one accepted, and records that step
     * in the same conditional update, so neither a replay nor two concurrent requests can use one code twice.
     *
     * @param LandlordUser|TenantUser $user
     * @param string $code
     */
    private function acceptCode(LandlordUser|TenantUser $user, string $code): bool
    {
        $code = preg_replace('/\s+/', '', $code) ?? '';
        $secret = $user->mfa_secret;
        if (preg_match('/^\d{6}$/', $code) !== 1 || ! is_string($secret) || $secret === '') {
            return false;
        }

        $step = $this->google2fa->verifyKeyNewer($secret, $code, $user->mfa_last_used_step ?? 0, config()->integer('mfa.totp_window'));
        if (! is_int($step)) {
            return false;
        }

        $accepted = $user->newQuery()->whereKey($user->getKey())->toBase()
            ->where(fn(QueryBuilder $query) => $query->whereNull('mfa_last_used_step')->orWhere('mfa_last_used_step', '<', $step))
            ->update(['mfa_last_used_step' => $step]) === 1;

        if ($accepted) {
            $user->forceFill(['mfa_last_used_step' => $step])->syncOriginalAttribute('mfa_last_used_step');
        }

        return $accepted;
    }

    /** @return list<string> */
    private function replaceRecoveryCodes(LandlordUser|TenantUser $user): array
    {
        $user->mfaRecoveryCodes()->delete();
        $codes = [];

        foreach (range(1, config()->integer('mfa.recovery_codes')) as $ignored) {
            $raw = '';
            for ($i = 0; $i < 8; $i++) {
                $raw .= self::RECOVERY_ALPHABET[random_int(0, strlen(self::RECOVERY_ALPHABET) - 1)];
            }

            $user->mfaRecoveryCodes()->create(['code_hash' => Hash::make($raw)]);
            $codes[] = substr($raw, 0, 4) . '-' . substr($raw, 4);
        }

        return $codes;
    }

    /**
     * Emails the user that their two-step verification was reset. A failure to send is reported but does not undo the
     * reset: the person asking is waiting to sign in.
     *
     * @param LandlordUser|TenantUser $user
     * @param TenantUser|null $by the workspace administrator who reset it; null when support or the server reset it
     */
    private function notifyOfReset(LandlordUser|TenantUser $user, TenantUser|null $by): void
    {
        try {
            $workspaceName = null;
            if ($user instanceof TenantUser) {
                $tenantName = tenant('name');
                $workspaceName = is_string($tenantName) && $tenantName !== '' ? $tenantName : null;
            }

            $user->notify(new TwoStepResetNotification(
                resetBy: $by === null ? null : trim($by->first_name . ' ' . $by->last_name),
                workspaceName: $workspaceName,
                resetAt: now()->toImmutable(),
            ));
        } catch (Throwable $e) {
            report($e);
        }
    }

    private static function normaliseRecoveryCode(string $code): string
    {
        return strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $code));
    }

    private function otpauthUri(LandlordUser|TenantUser $user, string $secret): string
    {
        $issuer = config()->string('mfa.issuer');
        $tenantId = tenant('id');
        $account = $user instanceof TenantUser ? $user->email . (is_string($tenantId) ? " ({$tenantId})" : '') : $user->email . ' (sys-admin)';

        return $this->google2fa->getQRCodeUrl($issuer, $account, $secret);
    }

    private function qrSvg(string $uri): string
    {
        return (new Writer(new ImageRenderer(new RendererStyle(192, 1), new SvgImageBackEnd())))->writeString($uri);
    }

    /**
     * Workspace events go to the workspace's activity log. Sys-admin events go to the application log, as the
     * landlord audit log records actions on a workspace.
     *
     * @param LandlordUser|TenantUser $user
     * @param string $event
     * @param array<string, mixed> $properties
     * @param LandlordUser|TenantUser|null|null $by
     */
    private function audit(LandlordUser|TenantUser $user, string $event, array $properties = [], LandlordUser|TenantUser|null $by = null): void
    {
        try {
            if ($user instanceof LandlordUser) {
                Log::info("auth.mfa_{$event}", [...$properties, 'user_id' => $user->id, 'email' => $user->email, 'by' => $by?->getKey()]);

                return;
            }

            activity('auth')->event("auth.mfa_{$event}")->performedOn($user)->causedBy($by ?? $user)->withProperties($properties)
                ->log('Two-step verification ' . Str::of($event)->replace('_', ' '));
        } catch (Throwable $e) {
            report($e);
        }
    }
}

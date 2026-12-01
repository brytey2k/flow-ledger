<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Two-step verification state shared by sys-admin and workspace users (see App\Services\MfaService). The secret is
 * encrypted at rest and hidden from serialisation; recovery codes are stored hashed.
 *
 * @property string|null $mfa_secret
 * @property Carbon|null $mfa_confirmed_at
 * @property int|null $mfa_last_used_step
 */
trait HasMfa
{
    /** @return class-string<Model> */
    abstract protected static function mfaRecoveryCodeModel(): string;

    public function initializeHasMfa(): void
    {
        $this->mergeCasts(['mfa_secret' => 'encrypted', 'mfa_confirmed_at' => 'datetime', 'mfa_last_used_step' => 'integer']);
        $this->makeHidden(['mfa_secret', 'mfa_last_used_step']);
    }

    /** @return HasMany<covariant Model, $this> */
    public function mfaRecoveryCodes(): HasMany
    {
        return $this->hasMany(static::mfaRecoveryCodeModel(), 'user_id');
    }

    public function hasMfaEnabled(): bool
    {
        return $this->mfa_confirmed_at !== null && is_string($this->mfa_secret) && $this->mfa_secret !== '';
    }
}

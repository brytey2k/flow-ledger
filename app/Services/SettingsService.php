<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\Tenant\EaziHrSyncState;
use App\Enums\Tenant\SettingKey;
use App\Models\Tenant\CostCode;
use App\Repositories\SettingsRepository;
use App\Support\Money;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class SettingsService
{
    public function __construct(
        private readonly SettingsRepository $repository,
    ) {}

    public function getLightLogoUrl(): string|null
    {
        return $this->getLogoUrlFor(SettingKey::LogoLight);
    }

    public function storeLightLogo(UploadedFile $file): void
    {
        $this->storeLogoFor(SettingKey::LogoLight, $file);
    }

    public function removeLightLogo(): void
    {
        $this->removeLogoFor(SettingKey::LogoLight);
    }

    public function getDarkLogoUrl(): string|null
    {
        return $this->getLogoUrlFor(SettingKey::LogoDark);
    }

    public function storeDarkLogo(UploadedFile $file): void
    {
        $this->storeLogoFor(SettingKey::LogoDark, $file);
    }

    public function removeDarkLogo(): void
    {
        $this->removeLogoFor(SettingKey::LogoDark);
    }

    public function getSmallLogoUrl(): string|null
    {
        return $this->getLogoUrlFor(SettingKey::LogoSmall);
    }

    public function storeSmallLogo(UploadedFile $file): void
    {
        $this->storeLogoFor(SettingKey::LogoSmall, $file);
    }

    public function removeSmallLogo(): void
    {
        $this->removeLogoFor(SettingKey::LogoSmall);
    }

    private function getLogoUrlFor(SettingKey $key): string|null
    {
        $setting = $this->repository->get($key);
        $path = $setting['path'] ?? null;

        if (! $path) {
            return null;
        }

        assert(is_string($path));

        return route('stancl.tenancy.asset', $path);
    }

    private function storeLogoFor(SettingKey $key, UploadedFile $file): void
    {
        $existing = $this->repository->get($key);
        $oldPath = is_string($existing['path'] ?? null) ? $existing['path'] : null;

        if ($oldPath !== null) {
            Storage::disk('public')->delete($oldPath);
        }

        $path = $file->store('branding', 'public');

        $this->repository->set($key, ['path' => $path]);

        $this->logSettingChange($key, $oldPath, $path);
    }

    private function removeLogoFor(SettingKey $key): void
    {
        $existing = $this->repository->get($key);
        $oldPath = is_string($existing['path'] ?? null) ? $existing['path'] : null;

        if ($oldPath !== null) {
            Storage::disk('public')->delete($oldPath);
        }

        $this->repository->set($key, ['path' => null]);

        $this->logSettingChange($key, $oldPath, null);
    }

    private function logSettingChange(SettingKey $key, mixed $oldValue, mixed $newValue): void
    {
        if ($oldValue === $newValue) {
            return;
        }

        activity()
            ->causedBy(auth()->user())
            ->event('settings.updated')
            ->withProperties(['key' => $key->value, 'old' => $oldValue, 'new' => $newValue])
            ->log("Setting '{$key->value}' updated");
    }

    public function getDefaultAdvanceCostCodeId(): int|null
    {
        $setting = $this->repository->get(SettingKey::DefaultAdvanceCostCode);

        if (! isset($setting['cost_code_id'])) {
            return null;
        }

        /** @var int $costCodeId */
        $costCodeId = $setting['cost_code_id'];

        return $costCodeId;
    }

    public function getDefaultAdvanceCostCode(): CostCode|null
    {
        $id = $this->getDefaultAdvanceCostCodeId();

        return $id ? CostCode::query()->find($id) : null;
    }

    public function setDefaultAdvanceCostCode(int|null $costCodeId): void
    {
        $oldCostCodeId = $this->getDefaultAdvanceCostCodeId();

        $this->repository->set(SettingKey::DefaultAdvanceCostCode, ['cost_code_id' => $costCodeId]);

        $this->logSettingChange(SettingKey::DefaultAdvanceCostCode, $oldCostCodeId, $costCodeId);
    }

    public function isExpenseSourceDocumentRequired(): bool
    {
        $setting = $this->repository->get(SettingKey::RequireExpenseSourceDocuments);

        return (bool) ($setting['required'] ?? false);
    }

    public function setRequireExpenseSourceDocuments(bool $required): void
    {
        $oldRequired = $this->isExpenseSourceDocumentRequired();

        $this->repository->set(SettingKey::RequireExpenseSourceDocuments, ['required' => $required]);

        $this->logSettingChange(SettingKey::RequireExpenseSourceDocuments, $oldRequired, $required);
    }

    /** Whether everyone signing in to this workspace must use two-step verification (here or at the IdP). */
    public function requiresTwoStep(): bool
    {
        $setting = $this->repository->get(SettingKey::RequireTwoStep);

        return (bool) ($setting['required'] ?? false);
    }

    public function setRequiresTwoStep(bool $required): void
    {
        $oldRequired = $this->requiresTwoStep();

        $this->repository->set(SettingKey::RequireTwoStep, ['required' => $required]);

        $this->logSettingChange(SettingKey::RequireTwoStep, $oldRequired, $required);
    }

    /** @return numeric-string|null the most one advance by USSD may be for, in the branch's own currency; null for no maximum */
    public function getUssdMaximumAmount(): string|null
    {
        $amount = $this->repository->get(SettingKey::UssdMaximumAmount)['amount'] ?? null;

        return is_string($amount) ? Money::of($amount) : null;
    }

    /** @param numeric-string|null $amount */
    public function setUssdMaximumAmount(string|null $amount): void
    {
        $oldAmount = $this->getUssdMaximumAmount();

        $this->repository->set(SettingKey::UssdMaximumAmount, ['amount' => $amount]);

        $this->logSettingChange(SettingKey::UssdMaximumAmount, $oldAmount, $amount);
    }

    public function isRetirementSourceDocumentRequired(): bool
    {
        $setting = $this->repository->get(SettingKey::RequireRetirementSourceDocuments);

        return (bool) ($setting['required'] ?? false);
    }

    public function setRequireRetirementSourceDocuments(bool $required): void
    {
        $oldRequired = $this->isRetirementSourceDocumentRequired();

        $this->repository->set(SettingKey::RequireRetirementSourceDocuments, ['required' => $required]);

        $this->logSettingChange(SettingKey::RequireRetirementSourceDocuments, $oldRequired, $required);
    }

    /**
     * @return array{grace_period_days: int, frequency_days: int, notify_submitter: bool, notify_approvers: bool, notify_role_ids: list<int>}
     */
    public function getRetirementReminderSettings(): array
    {
        $setting = $this->repository->get(SettingKey::RetirementReminders) ?? [];

        return [
            'grace_period_days' => isset($setting['grace_period_days']) && is_scalar($setting['grace_period_days']) ? (int) $setting['grace_period_days'] : 7,
            'frequency_days' => isset($setting['frequency_days']) && is_scalar($setting['frequency_days']) ? (int) $setting['frequency_days'] : 7,
            'notify_submitter' => (bool) ($setting['notify_submitter'] ?? true),
            'notify_approvers' => (bool) ($setting['notify_approvers'] ?? true),
            'notify_role_ids' => array_values(array_map(static fn(mixed $v): int => is_scalar($v) ? (int) $v : 0, (array) ($setting['notify_role_ids'] ?? []))),
        ];
    }

    /**
     * @param array{grace_period_days: int, frequency_days: int, notify_submitter: bool, notify_approvers: bool, notify_role_ids: list<int>} $data
     */
    /**
     * @param array{grace_period_days: int, frequency_days: int, notify_submitter: bool, notify_approvers: bool, notify_role_ids: list<int>} $data
     */
    public function setRetirementReminderSettings(array $data): void
    {
        $oldSettings = $this->getRetirementReminderSettings();

        $this->repository->set(SettingKey::RetirementReminders, $data);

        $this->logSettingChange(SettingKey::RetirementReminders, $oldSettings, $this->getRetirementReminderSettings());
    }

    public function getSsoDefaultBranchId(): int|null
    {
        $setting = $this->repository->get(SettingKey::SsoDefaultBranch);

        if (! isset($setting['branch_id'])) {
            return null;
        }

        /** @var int $branchId */
        $branchId = $setting['branch_id'];

        return $branchId;
    }

    public function setSsoDefaultBranch(int|null $branchId): void
    {
        $oldBranchId = $this->getSsoDefaultBranchId();

        $this->repository->set(SettingKey::SsoDefaultBranch, ['branch_id' => $branchId]);

        $this->logSettingChange(SettingKey::SsoDefaultBranch, $oldBranchId, $branchId);
    }

    public function getSsoStaffRoleName(): string|null
    {
        $setting = $this->repository->get(SettingKey::SsoStaffRole);

        if (! isset($setting['role_name']) || ! is_string($setting['role_name'])) {
            return null;
        }

        return $setting['role_name'] ?: null;
    }

    public function setSsoStaffRoleName(string|null $roleName): void
    {
        $oldRoleName = $this->getSsoStaffRoleName();

        $this->repository->set(SettingKey::SsoStaffRole, ['role_name' => $roleName]);

        $this->logSettingChange(SettingKey::SsoStaffRole, $oldRoleName, $this->getSsoStaffRoleName());
    }

    /**
     * Whether this tenant posts its cash movements to Business, where its Business organisation is, and the
     * first day it posts: movements dated before `live_from` were already in the ledger as opening balances
     * when the integration went live.
     *
     * @return array{enabled: bool, live_from: string|null}
     */
    public function getAccountingIntegrationSettings(): array
    {
        $setting = $this->repository->get(SettingKey::AccountingIntegration) ?? [];

        return [
            'enabled' => (bool) ($setting['enabled'] ?? false),
            'live_from' => isset($setting['live_from']) && is_string($setting['live_from']) ? $setting['live_from'] : null,
        ];
    }

    /** @param array{enabled: bool, live_from: string|null} $data A Business address saved per tenant before it was fixed is dropped. */
    public function setAccountingIntegrationSettings(array $data): void
    {
        $oldSettings = $this->getAccountingIntegrationSettings();

        $this->repository->set(SettingKey::AccountingIntegration, $data);

        $this->logSettingChange(SettingKey::AccountingIntegration, $oldSettings, $this->getAccountingIntegrationSettings());
    }

    /** Whether this organisation takes its staff records from Eazi HR. */
    /**
     * The organisation's link to Eazi HR: its own switch (`enabled`, its consent) and the state Eazi HR set, with when.
     *
     * @return array{enabled: bool, state: EaziHrSyncState, changed_at: string|null}
     */
    public function getEaziHrStaffSync(): array
    {
        $setting = $this->repository->get(SettingKey::EaziHrStaffSync) ?? [];
        $state = is_string($setting['state'] ?? null) ? EaziHrSyncState::tryFrom($setting['state']) : null;

        return [
            'enabled' => (bool) ($setting['enabled'] ?? false),
            'state' => $state ?? EaziHrSyncState::Off,
            'changed_at' => is_string($setting['changed_at'] ?? null) ? $setting['changed_at'] : null,
        ];
    }

    public function isEaziHrStaffSyncEnabled(): bool
    {
        return $this->getEaziHrStaffSync()['enabled'];
    }

    /** Switching the link off and on again keeps the state Eazi HR set. */
    public function setEaziHrStaffSyncEnabled(bool $enabled): void
    {
        $current = $this->getEaziHrStaffSync();

        $this->repository->set(SettingKey::EaziHrStaffSync, [
            'enabled' => $enabled,
            'state' => $current['state']->value,
            'changed_at' => $current['changed_at'],
        ]);

        $this->logSettingChange(SettingKey::EaziHrStaffSync, $current['enabled'], $enabled);
    }

    public function setEaziHrSyncState(EaziHrSyncState $state, string $changedAt): void
    {
        $current = $this->getEaziHrStaffSync();

        $this->repository->set(SettingKey::EaziHrStaffSync, [
            'enabled' => $current['enabled'],
            'state' => $state->value,
            'changed_at' => $changedAt,
        ]);

        $this->logSettingChange(SettingKey::EaziHrStaffSync, $current['state']->value, $state->value);
    }

    /**
     * How far this tenant has read Business's change feed, and for which Business destination: a cursor means
     * nothing to a different Business organisation.
     *
     * @return array{destination: string|null, cursor: int}
     */
    public function getAccountingChangesCursor(): array
    {
        $setting = $this->repository->get(SettingKey::AccountingChangesCursor) ?? [];

        return [
            'destination' => isset($setting['destination']) && is_string($setting['destination']) ? $setting['destination'] : null,
            'cursor' => isset($setting['cursor']) && is_int($setting['cursor']) ? $setting['cursor'] : 0,
        ];
    }

    public function setAccountingChangesCursor(string $destination, int $cursor): void
    {
        $this->repository->set(SettingKey::AccountingChangesCursor, ['destination' => $destination, 'cursor' => $cursor]);
    }
}

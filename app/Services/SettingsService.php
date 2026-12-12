<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\Tenant\SettingKey;
use App\Models\Tenant\CostCode;
use App\Repositories\SettingsRepository;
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
     * @return array{enabled: bool, base_url: string|null, live_from: string|null}
     */
    public function getAccountingIntegrationSettings(): array
    {
        $setting = $this->repository->get(SettingKey::AccountingIntegration) ?? [];

        return [
            'enabled' => (bool) ($setting['enabled'] ?? false),
            'base_url' => isset($setting['base_url']) && is_string($setting['base_url']) ? $setting['base_url'] : null,
            'live_from' => isset($setting['live_from']) && is_string($setting['live_from']) ? $setting['live_from'] : null,
        ];
    }

    /** @param array{enabled: bool, base_url: string|null, live_from: string|null} $data */
    public function setAccountingIntegrationSettings(array $data): void
    {
        $oldSettings = $this->getAccountingIntegrationSettings();

        $this->repository->set(SettingKey::AccountingIntegration, $data);

        $this->logSettingChange(SettingKey::AccountingIntegration, $oldSettings, $this->getAccountingIntegrationSettings());
    }

    /**
     * Whether eazi-hr may write to this tenant, the IAM client it signs in as, and the eazi-hr address payroll
     * deduction requests are sent to.
     *
     * @return array{enabled: bool, client_id: string|null, base_url: string|null}
     */
    public function getEaziHrIntegrationSettings(): array
    {
        $setting = $this->repository->get(SettingKey::EaziHrIntegration) ?? [];

        return [
            'enabled' => (bool) ($setting['enabled'] ?? false),
            'client_id' => isset($setting['client_id']) && is_string($setting['client_id']) && $setting['client_id'] !== '' ? $setting['client_id'] : null,
            'base_url' => isset($setting['base_url']) && is_string($setting['base_url']) && $setting['base_url'] !== '' ? $setting['base_url'] : null,
        ];
    }

    /** @param array{enabled: bool, client_id: string|null, base_url: string|null} $data */
    public function setEaziHrIntegrationSettings(array $data): void
    {
        $oldSettings = $this->getEaziHrIntegrationSettings();

        $this->repository->set(SettingKey::EaziHrIntegration, $data);

        $this->logSettingChange(SettingKey::EaziHrIntegration, $oldSettings, $this->getEaziHrIntegrationSettings());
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

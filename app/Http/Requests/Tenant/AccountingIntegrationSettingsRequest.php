<?php

declare(strict_types=1);

namespace App\Http\Requests\Tenant;

use App\Enums\Tenant\LedgerAccountRole;
use App\Enums\Tenant\PermissionKey;
use App\Models\Tenant\Branch;
use App\Models\Tenant\CostCode;
use App\Rules\Tenant\AccountingBaseUrl;
use Illuminate\Foundation\Http\FormRequest;

/**
 * @phpstan-type AccountPick array{role: LedgerAccountRole, mappable_type: string|null, mappable_id: int|null, account_id: int|null, field: string}
 */
class AccountingIntegrationSettingsRequest extends FormRequest
{
    /** The account roles picked once for the whole organisation. */
    public const array TENANT_ROLES = [LedgerAccountRole::StaffAdvances, LedgerAccountRole::CashClearing, LedgerAccountRole::UncodedExpense];

    public function authorize(): bool
    {
        return $this->user()?->can(PermissionKey::ManageAccountingIntegration->value) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'enabled' => ['sometimes', 'boolean'],
            'base_url' => ['nullable', 'required_if_accepted:enabled', 'string', 'max:2000', new AccountingBaseUrl()],
            'live_from' => ['nullable', 'date_format:Y-m-d'],
            'accounts' => ['sometimes', 'array'],
            'accounts.*' => ['nullable', 'integer', 'min:1'],
            'branch_accounts' => ['sometimes', 'array'],
            'branch_accounts.*' => ['nullable', 'integer', 'min:1'],
            'cost_code_accounts' => ['sometimes', 'array'],
            'cost_code_accounts.*' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /** @return array{enabled: bool, base_url: string|null, live_from: string|null} */
    public function settings(): array
    {
        $baseUrl = $this->string('base_url')->trim()->toString();

        return [
            'enabled' => $this->boolean('enabled'),
            'base_url' => $baseUrl === '' ? null : rtrim($baseUrl, '/'),
            'live_from' => $this->filled('live_from') ? $this->string('live_from')->toString() : null,
        ];
    }

    /**
     * Every account picked on the form, including the ones cleared, for branches and cost codes that exist.
     *
     * @return list<AccountPick>
     */
    public function picks(): array
    {
        $picks = [];

        foreach (self::TENANT_ROLES as $role) {
            $picks[] = $this->pick($role, null, null, "accounts.{$role->value}");
        }

        $branchMorph = (new Branch())->getMorphClass();
        /** @var list<int> $branchIds */
        $branchIds = Branch::query()->whereIn('id', array_keys($this->arrayInput('branch_accounts')))->pluck('id')->all();
        foreach ($branchIds as $branchId) {
            $picks[] = $this->pick(LedgerAccountRole::BranchCash, $branchMorph, $branchId, "branch_accounts.{$branchId}");
        }

        $costCodeMorph = (new CostCode())->getMorphClass();
        /** @var list<int> $costCodeIds */
        $costCodeIds = CostCode::query()->whereIn('id', array_keys($this->arrayInput('cost_code_accounts')))->pluck('id')->all();
        foreach ($costCodeIds as $costCodeId) {
            $picks[] = $this->pick(LedgerAccountRole::Expense, $costCodeMorph, $costCodeId, "cost_code_accounts.{$costCodeId}");
        }

        return $picks;
    }

    /**
     * @param LedgerAccountRole $role
     * @param string|null $mappableType
     * @param int|null $mappableId
     * @param string $field
     *
     * @return AccountPick
     */
    private function pick(LedgerAccountRole $role, string|null $mappableType, int|null $mappableId, string $field): array
    {
        $accountId = $this->input($field);

        return [
            'role' => $role,
            'mappable_type' => $mappableType,
            'mappable_id' => $mappableId,
            'account_id' => is_numeric($accountId) ? (int) $accountId : null,
            'field' => $field,
        ];
    }

    /** @return array<array-key, mixed> */
    private function arrayInput(string $key): array
    {
        $value = $this->input($key);

        return is_array($value) ? $value : [];
    }
}

<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\BillingReceipt;
use App\Enums\BillingStatus;
use App\Enums\FeatureFlag;
use App\Features\BillingManaged;
use App\Interfaces\FeatureFlagServiceInterface;
use App\Models\Landlord\TenantEntitlement;
use App\Models\Tenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Laravel\Pennant\Feature;

/**
 * Keeps what Eazi billing sends for each tenant (by push or by the daily pull) and, for a tenant billing manages,
 * applies it: billing's features become the tenant's feature flags (never the sign-in ones), and its status decides the
 * past-due banner and read-only. A tenant billing doesn't manage keeps its own flags; the landlord page shows how they
 * differ from billing's. Nothing is applied while BILLING_ENABLED is off.
 */
class BillingEntitlementService
{
    public function __construct(private readonly FeatureFlagServiceInterface $flags) {}

    public static function isEnabled(): bool
    {
        return config()->boolean('billing.enabled');
    }

    /**
     * Stores one tenant's entitlements, unless a version as new is already stored, and applies them if billing manages
     * the tenant.
     *
     * @param array<mixed> $payload as billing sends it
     *
     * @throws \Illuminate\Validation\ValidationException when it isn't billing's shape
     */
    public function receive(array $payload): BillingReceipt
    {
        /** @var array{iam_tenant_id: string, version: int, status: string, plan: string|null, features: array<string, bool>, limits: array<string, int|null>|null, read_only: bool, trial_ends_at: string|null, current_period_end: string|null, data_deletion_due_on: string|null} $entitlements */
        $entitlements = Validator::make($payload, self::rules())->validate();

        $tenant = Tenant::query()->where('idp_tenant_id', $entitlements['iam_tenant_id'])->first();

        if ($tenant === null) {
            return BillingReceipt::UnknownTenant;
        }

        $receipt = DB::transaction(function () use ($tenant, $entitlements): BillingReceipt {
            // Locking the tenant makes two deliveries for it take turns, so the newer version always ends up stored.
            Tenant::query()->whereKey($tenant->getKey())->lockForUpdate()->first();
            $stored = TenantEntitlement::query()->where('tenant_id', $tenant->tenantId())->first();

            if ($stored !== null && $stored->version >= $entitlements['version']) {
                return BillingReceipt::Stale;
            }

            TenantEntitlement::query()->updateOrCreate(['tenant_id' => $tenant->tenantId()], [
                'version' => $entitlements['version'],
                'status' => $entitlements['status'],
                'plan' => $entitlements['plan'] ?? null,
                'features' => $entitlements['features'],
                'limits' => $entitlements['limits'] ?? [],
                'read_only' => $entitlements['read_only'],
                'trial_ends_at' => $entitlements['trial_ends_at'] ?? null,
                'current_period_end' => $entitlements['current_period_end'] ?? null,
                'data_deletion_due_on' => $entitlements['data_deletion_due_on'] ?? null,
                'received_at' => now(),
            ]);

            return BillingReceipt::Stored;
        });

        if ($receipt === BillingReceipt::Stored && $this->manages($tenant)) {
            $this->apply($tenant);
        }

        return $receipt;
    }

    /** @return array<string, list<mixed>> */
    public static function rules(): array
    {
        return [
            'iam_tenant_id' => ['required', 'string', 'max:255'],
            'product' => ['required', 'string', Rule::in([config()->string('billing.product')])],
            'version' => ['required', 'integer', 'min:1'],
            'status' => ['required', Rule::enum(BillingStatus::class)],
            'plan' => ['nullable', 'string', 'max:255'],
            'features' => ['present', 'array'],
            'features.*' => ['boolean'],
            'limits' => ['nullable', 'array'],
            'limits.*' => ['nullable', 'integer', 'min:0'],
            'read_only' => ['required', 'boolean'],
            'trial_ends_at' => ['nullable', 'date'],
            'current_period_end' => ['nullable', 'date'],
            'data_deletion_due_on' => ['nullable', 'date'],
        ];
    }

    /** Whether the landlord handed the tenant to billing (its flag), whether or not billing is switched on. */
    public function isHandedToBilling(Tenant $tenant): bool
    {
        return Feature::for($tenant)->active(BillingManaged::class);
    }

    /** Whether billing decides the tenant's flags and lifecycle now: handed over, and billing switched on. */
    public function manages(Tenant $tenant): bool
    {
        return self::isEnabled() && $this->isHandedToBilling($tenant);
    }

    /** Hands the tenant to billing, applying what billing last sent, or gives it back its own flags as they stand. */
    public function setHandedToBilling(Tenant $tenant, bool $handedOver): void
    {
        if ($handedOver) {
            Feature::for($tenant)->activate(BillingManaged::class);
        } else {
            Feature::for($tenant)->deactivate(BillingManaged::class);
        }

        if ($this->manages($tenant)) {
            $this->apply($tenant);
        }
    }

    public function current(Tenant $tenant): TenantEntitlement|null
    {
        return TenantEntitlement::query()->where('tenant_id', $tenant->tenantId())->first();
    }

    /**
     * Sets the tenant's flags to billing's features. A flag billing didn't send is left as it is, and the sign-in flags
     * are never touched.
     *
     * @param Tenant $tenant
     */
    public function apply(Tenant $tenant): void
    {
        $entitlement = $this->current($tenant);

        if ($entitlement === null) {
            return;
        }

        foreach ($this->billingFlags($entitlement) as $flag => $enabled) {
            $feature = FeatureFlag::from($flag);

            if ($enabled) {
                $this->flags->activate($feature, $tenant);
            } else {
                $this->flags->deactivate($feature, $tenant);
            }
        }
    }

    /**
     * Every flag billing sets, with billing's value (null when billing didn't send it) and the tenant's own.
     *
     * @param Tenant $tenant
     * @param TenantEntitlement $entitlement
     *
     * @return list<array{flag: FeatureFlag, billing: bool|null, tenant: bool}>
     */
    public function comparison(Tenant $tenant, TenantEntitlement $entitlement): array
    {
        $own = $this->flags->getAll($tenant);
        $billing = $this->billingFlags($entitlement);
        $rows = [];

        foreach (FeatureFlag::cases() as $flag) {
            if ($flag->isSetByBilling()) {
                $rows[] = ['flag' => $flag, 'billing' => $billing[$flag->value] ?? null, 'tenant' => (bool) ($own[$flag->value] ?? false)];
            }
        }

        return $rows;
    }

    /** Suspended or cancelled while billing manages the tenant: people may sign in, view and export, but not change. */
    public function isReadOnly(Tenant $tenant): bool
    {
        return $this->managedEntitlement($tenant)?->read_only === true;
    }

    /** The tenant's entitlements, while billing manages it. */
    public function managedEntitlement(Tenant $tenant): TenantEntitlement|null
    {
        return $this->manages($tenant) ? $this->current($tenant) : null;
    }

    /** Billing's customer page, where an owner pays or changes plan. */
    public static function payUrl(): string
    {
        return config()->string('billing.url') . '/pay';
    }

    /**
     * The features billing sent that are flags it may set.
     *
     * @param TenantEntitlement $entitlement
     *
     * @return array<string, bool>
     */
    private function billingFlags(TenantEntitlement $entitlement): array
    {
        $flags = [];

        foreach ($entitlement->features as $key => $enabled) {
            $flag = FeatureFlag::tryFrom((string) $key);

            if ($flag !== null && $flag->isSetByBilling()) {
                $flags[$flag->value] = (bool) $enabled;
            }
        }

        return $flags;
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Landlord;

use App\Models\Landlord\TenantEntitlement;
use Spatie\LaravelData\Data;

/**
 * What Eazi billing last sent for a tenant.
 */
final class TenantEntitlementData extends Data
{
    public function __construct(
        public int $version,
        /** trialing, active, past_due, suspended or cancelled */
        public string $status,
        public string|null $plan,
        public bool $readOnly,
        /** The most active staff members the plan covers; null for no limit. */
        public int|null $staffLimit,
        /** ISO 8601 */
        public string $receivedAt,
        public string|null $trialEndsAt,
        public string|null $currentPeriodEnd,
        public string|null $dataDeletionDueOn,
    ) {}

    public static function fromModel(TenantEntitlement $entitlement): self
    {
        return new self(
            version: $entitlement->version,
            status: $entitlement->status->value,
            plan: $entitlement->plan,
            readOnly: $entitlement->read_only,
            staffLimit: $entitlement->staffLimit(),
            receivedAt: $entitlement->received_at->toIso8601String(),
            trialEndsAt: $entitlement->trial_ends_at?->toIso8601String(),
            currentPeriodEnd: $entitlement->current_period_end?->toDateString(),
            dataDeletionDueOn: $entitlement->data_deletion_due_on?->toDateString(),
        );
    }
}

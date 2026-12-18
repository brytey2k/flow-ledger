<?php

declare(strict_types=1);

namespace App\Models\Landlord;

use App\Enums\BillingStatus;
use App\Models\Tenant;
use Database\Factories\Landlord\TenantEntitlementFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

/**
 * The latest entitlements Eazi billing sent for a tenant. Stored whether or not billing manages the tenant.
 *
 * @property int $id
 * @property string $tenant_id
 * @property int $version billing's version; an older or equal one that arrives later is ignored
 * @property BillingStatus $status
 * @property string|null $plan
 * @property array<string, bool> $features every feature billing knows for Flow Ledger, keyed like FeatureFlag
 * @property array<string, int|null> $limits null for no limit
 * @property bool $read_only true while suspended or cancelled
 * @property \Carbon\Carbon|null $trial_ends_at
 * @property \Carbon\Carbon|null $current_period_end
 * @property \Carbon\Carbon|null $data_deletion_due_on
 * @property \Carbon\Carbon $received_at
 * @property \Carbon\Carbon|null $created_at
 * @property \Carbon\Carbon|null $updated_at
 * @property-read Tenant|null $tenant
 */
class TenantEntitlement extends Model
{
    use CentralConnection;

    /** @use HasFactory<TenantEntitlementFactory> */
    use HasFactory;

    protected $fillable = ['tenant_id', 'version', 'status', 'plan', 'features', 'limits', 'read_only', 'trial_ends_at', 'current_period_end', 'data_deletion_due_on', 'received_at'];

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'status' => BillingStatus::class,
            'features' => 'array',
            'limits' => 'array',
            'read_only' => 'boolean',
            'trial_ends_at' => 'datetime',
            'current_period_end' => 'date',
            'data_deletion_due_on' => 'date',
            'received_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Tenant, $this> */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /** The most staff members the plan includes; null for no limit. */
    public function staffLimit(): int|null
    {
        $limit = $this->limits[config()->string('billing.staff_limit')] ?? null;

        return is_int($limit) ? $limit : null;
    }
}

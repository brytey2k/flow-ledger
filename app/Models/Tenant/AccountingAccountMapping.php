<?php

declare(strict_types=1);

namespace App\Models\Tenant;

use App\Enums\Tenant\LedgerAccountRole;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * The Business ledger account one flow-ledger account role posts to, for a branch, a cost code, or (with no
 * mappable) the whole tenant.
 *
 * @property int $id
 * @property LedgerAccountRole $role
 * @property string|null $mappable_type
 * @property int|null $mappable_id
 * @property int $business_account_id
 * @property string $business_account_code
 * @property string $business_account_name
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read Model|\Eloquent|null $mappable
 *
 * @mixin \Eloquent
 */
class AccountingAccountMapping extends Model
{
    /** @use HasFactory<\Database\Factories\Tenant\AccountingAccountMappingFactory> */
    use HasFactory;

    protected $guarded = ['id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'role' => LedgerAccountRole::class,
            'business_account_id' => 'integer',
        ];
    }

    /** @return MorphTo<Model, $this> */
    public function mappable(): MorphTo
    {
        return $this->morphTo();
    }
}

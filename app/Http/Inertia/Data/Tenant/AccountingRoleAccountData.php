<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Enums\Tenant\LedgerAccountRole;
use Spatie\LaravelData\Data;

/**
 * An organisation-wide ledger role and the Business account picked for it.
 */
final class AccountingRoleAccountData extends Data
{
    public function __construct(
        public LedgerAccountRole $role,
        public BusinessAccountData|null $account,
    ) {}
}

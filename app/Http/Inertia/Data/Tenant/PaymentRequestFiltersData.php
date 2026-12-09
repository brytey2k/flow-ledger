<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use Spatie\LaravelData\Data;

/**
 * The filters the payment requests list is narrowed by, as they are in the URL; null where one is not set.
 */
final class PaymentRequestFiltersData extends Data
{
    public function __construct(
        /** The search on request number, staff name, notes or disbursement reference. */
        public string|null $query,
        /** A request status, or pending_retirement for disbursed advances not yet being retired. */
        public string|null $status,
        /** branch (every request in the user's branches) or mine (the user's own). */
        public string $scope,
        public int|null $branchId,
    ) {}
}

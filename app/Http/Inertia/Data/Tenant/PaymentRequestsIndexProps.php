<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Http\Inertia\Data\OptionData;
use App\Http\Inertia\Data\PaginationData;
use Spatie\LaravelData\Data;

/**
 * The props of Tenant/PaymentRequests/Index.
 */
final class PaymentRequestsIndexProps extends Data
{
    /**
     * @param list<PaymentRequestListItemData> $requests this page's requests, newest first
     * @param PaginationData $pagination
     * @param list<OptionData> $branches the user's branches, by name, for the branch filter
     * @param PaymentRequestFiltersData $filters
     * @param PaymentRequestAbilities $can
     */
    public function __construct(
        public array $requests,
        public PaginationData $pagination,
        public array $branches,
        public PaymentRequestFiltersData $filters,
        public PaymentRequestAbilities $can,
    ) {}
}

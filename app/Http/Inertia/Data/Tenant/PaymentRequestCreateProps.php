<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Http\Inertia\Data\OptionData;
use Spatie\LaravelData\Data;

/**
 * The props of Tenant/PaymentRequests/Create.
 */
final class PaymentRequestCreateProps extends Data
{
    /**
     * @param PaymentRequestRequesterData $requester the signed-in staff member, who the request is made by
     * @param string $currency the branch currency the request is made in: "GHS — Ghana Cedi"
     * @param list<OptionData> $costCodes every cost code, by code, labelled "code — name"
     */
    public function __construct(
        public PaymentRequestRequesterData $requester,
        public string $currency,
        public array $costCodes,
    ) {}
}

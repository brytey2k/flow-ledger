<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Http\Inertia\Data\OptionData;
use Spatie\LaravelData\Data;

/**
 * The props of Tenant/PaymentRequests/Edit.
 */
final class PaymentRequestEditProps extends Data
{
    /**
     * @param int $id
     * @param string $type advance or expense; it cannot be changed once the request exists
     * @param string|null $notes
     * @param list<PaymentRequestFormItemData> $items
     * @param PaymentRequestRequesterData $requester
     * @param string $currency the request's currency: "GHS — Ghana Cedi"
     * @param list<OptionData> $costCodes every cost code, by code, labelled "code — name"
     */
    public function __construct(
        public int $id,
        public string $type,
        public string|null $notes,
        public array $items,
        public PaymentRequestRequesterData $requester,
        public string $currency,
        public array $costCodes,
    ) {}
}

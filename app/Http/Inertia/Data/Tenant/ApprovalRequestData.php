<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Models\Tenant\Branch;
use App\Models\Tenant\Currency;
use App\Models\Tenant\PaymentRequest;
use App\Models\Tenant\PaymentRequestItem;
use App\Models\Tenant\RetirementRequest;
use App\Models\Tenant\RetirementRequestItem;
use App\Models\Tenant\Staff;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;

/**
 * The payment request or retirement an approver is reviewing.
 */
final class ApprovalRequestData extends Data
{
    /**
     * @param int $id
     * @param string $type
     * @param string $url
     * @param string|null $staffName
     * @param string|null $branchName
     * @param string|null $currencyShortName
     * @param string $currencySymbol
     * @param string $totalAmount
     * @param CarbonImmutable|null $submittedAt
     * @param string|null $notes
     * @param ApprovalRetiredRequestData|null $retiredRequest
     * @param list<ApprovalRequestItemData> $items
     * @param bool $requestedByUssd
     */
    public function __construct(
        public int $id,
        /** advance, expense or retirement */
        public string $type,
        /** The request's own page. */
        public string $url,
        public string|null $staffName,
        public string|null $branchName,
        public string|null $currencyShortName,
        public string $currencySymbol,
        /** Without the symbol: "1,650.00". A retirement's is what was spent. */
        public string $totalAmount,
        public CarbonImmutable|null $submittedAt,
        public string|null $notes,
        /** For a retirement, the advance it accounts for. */
        public ApprovalRetiredRequestData|null $retiredRequest,
        public array $items,
        /** True for a payment request made by dialling a USSD code. */
        public bool $requestedByUssd,
    ) {}

    public static function fromModel(PaymentRequest|RetirementRequest $request): self
    {
        /** @var Staff|null $staff */
        $staff = $request->staff;
        /** @var Branch|null $branch */
        $branch = $request->branch;
        /** @var Currency|null $currency */
        $currency = $request->currency;
        $retired = $request instanceof RetirementRequest ? $request->paymentRequest : null;

        return new self(
            id: $request->id,
            type: $request->type,
            url: $request instanceof RetirementRequest
                ? route('retirement-requests.show', $request)
                : route('payment-requests.show', $request),
            staffName: $staff?->full_name,
            branchName: $branch?->name,
            currencyShortName: $currency?->short_name,
            currencySymbol: $currency->symbol ?? '',
            totalAmount: number_format(ApprovalInboxItemData::total($request), 2),
            submittedAt: CarbonImmutable::make($request->submitted_at),
            notes: $request->notes === null || $request->notes === '' ? null : (string) $request->notes,
            retiredRequest: $retired === null ? null : ApprovalRetiredRequestData::fromModel($retired),
            items: array_values($request->items
                ->map(fn(PaymentRequestItem|RetirementRequestItem $item): ApprovalRequestItemData => ApprovalRequestItemData::fromModel($item))
                ->all()),
            requestedByUssd: $request instanceof PaymentRequest && $request->wasRequestedByUssd(),
        );
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;

/**
 * A payment request as its own page shows it. Money is formatted as the server words it: "1,234.50".
 */
final class PaymentRequestDetailData extends Data
{
    public function __construct(
        public int $id,
        /** advance or expense */
        public string $type,
        /** draft, in_workflow, approved, disbursed, retired, sent_back, cancelled or denied */
        public string $status,
        /** The version of the workflow the request is going through, while it is in one. */
        public int|null $workflowVersion,
        public CarbonImmutable|null $createdAt,
        public string|null $staffName,
        public string|null $branchName,
        /** The currency's code and name, "GHS — Ghana Cedi", or null when the request has none. */
        public string|null $currencyLabel,
        public string|null $currencySymbol,
        public string $totalAmount,
        public CarbonImmutable|null $submittedAt,
        public CarbonImmutable|null $approvedAt,
        /** Set for a cancelled request: when, and at which stage. */
        public PaymentRequestCancellationData|null $cancellation,
        public string|null $notes,
        public CarbonImmutable|null $disbursedAt,
        /** cash, bank_transfer, mobile_money or cheque */
        public string|null $disbursementMethod,
        public string|null $disbursementReference,
        /** True for a request made by dialling a USSD code. */
        public bool $requestedByUssd,
    ) {}
}

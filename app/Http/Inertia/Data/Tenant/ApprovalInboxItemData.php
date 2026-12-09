<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Models\Tenant\Branch;
use App\Models\Tenant\Currency;
use App\Models\Tenant\PaymentRequest;
use App\Models\Tenant\RetirementRequest;
use App\Models\Tenant\Staff;
use App\Models\Tenant\WorkflowInstanceStage;
use App\Models\Tenant\WorkflowStage;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;

/**
 * A stage waiting on the user's decision, as the approvals inbox lists it.
 */
final class ApprovalInboxItemData extends Data
{
    public function __construct(
        /** The stage of the request's workflow that waits on the user: the review page's key. */
        public int $instanceStageId,
        public int $requestId,
        public string|null $staffName,
        public string|null $branchName,
        /** advance, expense or retirement */
        public string $type,
        public string $currencySymbol,
        /** The request's total without its symbol: "1,650.00". A retirement's is what was spent. */
        public string $totalAmount,
        public string $stageName,
        public CarbonImmutable|null $submittedAt,
    ) {}

    public static function fromModel(WorkflowInstanceStage $instanceStage): self
    {
        /** @var PaymentRequest|RetirementRequest $request */
        $request = $instanceStage->instance?->workflowable;
        /** @var WorkflowStage $stage */
        $stage = $instanceStage->stage;
        /** @var Staff|null $staff */
        $staff = $request->staff;
        /** @var Branch|null $branch */
        $branch = $request->branch;
        /** @var Currency|null $currency */
        $currency = $request->currency;

        return new self(
            instanceStageId: $instanceStage->id,
            requestId: $request->id,
            staffName: $staff?->full_name,
            branchName: $branch?->name,
            type: $request->type,
            currencySymbol: $currency->symbol ?? '',
            totalAmount: number_format(self::total($request), 2),
            stageName: $stage->name,
            submittedAt: CarbonImmutable::make($request->submitted_at),
        );
    }

    /**
     * What the request asks to have approved: a payment request's total, or what a retirement says was spent.
     *
     * @param PaymentRequest|RetirementRequest $request
     */
    public static function total(PaymentRequest|RetirementRequest $request): float
    {
        return (float) ($request instanceof RetirementRequest ? $request->total_amount_expended : $request->total_amount);
    }
}

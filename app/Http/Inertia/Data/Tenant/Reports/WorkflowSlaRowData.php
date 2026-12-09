<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant\Reports;

use App\Models\Tenant\PaymentRequest;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;

/**
 * An approved request and whether it was approved within the target.
 */
final class WorkflowSlaRowData extends Data
{
    public function __construct(
        public int $id,
        public string|null $staffName,
        /** advance or expense */
        public string $type,
        public CarbonImmutable|null $submittedAt,
        public CarbonImmutable|null $approvedAt,
        /** Whole days from submission to approval. */
        public int $days,
        public bool $compliant,
    ) {}

    public static function fromRow(PaymentRequest $request, int $days, bool $compliant): self
    {
        return new self(
            id: $request->id,
            staffName: $request->staff?->full_name,
            type: $request->type,
            submittedAt: $request->submitted_at?->toImmutable(),
            approvedAt: $request->approved_at?->toImmutable(),
            days: $days,
            compliant: $compliant,
        );
    }
}

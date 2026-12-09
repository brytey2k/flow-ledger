<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;

/**
 * When a payment request was cancelled and the workflow stage it was cancelled at; either may be unknown.
 */
final class PaymentRequestCancellationData extends Data
{
    public function __construct(
        public CarbonImmutable|null $cancelledAt,
        public string|null $stageName,
    ) {}
}

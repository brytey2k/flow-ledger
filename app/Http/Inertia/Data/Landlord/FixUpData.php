<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Landlord;

use App\Enums\TenantFixUp;
use Spatie\LaravelData\Data;

/**
 * A repair the fix-ups page offers, and what its form asks for.
 */
final class FixUpData extends Data
{
    public function __construct(
        /** The fix-up's key, which the run route takes. */
        public string $value,
        public string $label,
        public string $description,
        /** Whether the form asks which kind of request (payment or retirement) the id is of. */
        public bool $asksKind,
        /** The record id field's label. */
        public string $recordLabel,
        public bool $recordRequired,
    ) {}

    public static function fromEnum(TenantFixUp $fixUp): self
    {
        return new self(
            value: $fixUp->value,
            label: $fixUp->label(),
            description: $fixUp->description(),
            asksKind: $fixUp === TenantFixUp::ForceCancelRequest,
            recordLabel: match ($fixUp) {
                TenantFixUp::ReopenRetirement => __('landlord.fix_ups.retirement_id'),
                TenantFixUp::ResendRetirementReminders => __('landlord.fix_ups.payment_request_id_optional'),
                default => __('landlord.fix_ups.request_id'),
            },
            recordRequired: $fixUp !== TenantFixUp::ResendRetirementReminders,
        );
    }
}

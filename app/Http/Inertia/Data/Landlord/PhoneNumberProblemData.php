<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Landlord;

use App\Enums\PhoneNumberProblem;
use Spatie\LaravelData\Data;

/**
 * A staff member whose stored phone number needs correcting.
 */
final class PhoneNumberProblemData extends Data
{
    public function __construct(
        public int $staffId,
        public string $name,
        public string|null $branch,
        /** The number as stored now. */
        public string $phone,
        public string $problemLabel,
        /** The number it was probably meant to be. */
        public string|null $suggestion,
        /** Whether the row starts ticked: only when the suggestion is certain. */
        public bool $selected,
    ) {}

    /** @param array{staff_id: int, name: string, branch: string|null, phone: string, problem: PhoneNumberProblem, suggestion: string|null} $row */
    public static function fromArray(array $row): self
    {
        return new self(
            staffId: $row['staff_id'],
            name: $row['name'],
            branch: $row['branch'],
            phone: $row['phone'],
            problemLabel: $row['problem']->label(),
            suggestion: $row['suggestion'],
            selected: $row['problem']->hasCertainFix(),
        );
    }
}

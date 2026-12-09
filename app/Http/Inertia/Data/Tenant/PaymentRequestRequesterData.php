<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Models\Tenant\Staff;
use Spatie\LaravelData\Data;

/**
 * The staff member a payment request is made by, as the request form's "Submitting As" box shows them.
 */
final class PaymentRequestRequesterData extends Data
{
    public function __construct(
        public string $name,
        public string|null $departmentName,
        public string|null $branchName,
    ) {}

    public static function fromModel(Staff $staff): self
    {
        return new self(
            name: $staff->full_name,
            departmentName: $staff->department?->name,
            branchName: $staff->branch?->name,
        );
    }
}

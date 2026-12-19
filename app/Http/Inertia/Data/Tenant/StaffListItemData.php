<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Models\Tenant\Staff;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;

/**
 * A staff member as a row of the staff list.
 */
final class StaffListItemData extends Data
{
    public function __construct(
        public int $id,
        public string $fullName,
        public string|null $departmentName,
        public string|null $positionName,
        public string|null $email,
        /** The number as stored, with its dial code (e.g. +233246227810). */
        public string|null $phone,
        public CarbonImmutable|null $createdAt,
        public bool $managedByEaziHr,
        /** `active`, `suspended` or `terminated`. */
        public string $employmentStatus,
    ) {}

    /**
     * Expects `department` and `position` to be loaded.
     *
     * @param Staff $staff
     */
    public static function fromModel(Staff $staff): self
    {
        return new self(
            id: $staff->id,
            fullName: $staff->full_name,
            departmentName: $staff->department?->name,
            positionName: $staff->position?->name,
            email: $staff->email,
            phone: $staff->phone,
            createdAt: $staff->created_at?->toImmutable(),
            managedByEaziHr: $staff->isManagedByEaziHr(),
            employmentStatus: $staff->employment_status->value,
        );
    }
}

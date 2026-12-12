<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Models\Tenant\Staff;
use App\Support\PhoneNumberFormatter;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;

/**
 * A staff member as the show and edit pages need it.
 */
final class StaffData extends Data
{
    public function __construct(
        public int $id,
        public string $firstName,
        public string $lastName,
        public string $fullName,
        public string|null $email,
        /** The number as stored, with its dial code (e.g. +233246227810). */
        public string|null $phone,
        /** The phone number's country (ISO 3166 alpha-2), for the form's country select; GH when there is no number. */
        public string $phoneCountry,
        /** The phone number without its dial code, for the form's number input. */
        public string $phoneNumber,
        public int $departmentId,
        public string|null $departmentName,
        public int $positionId,
        public int|null $branchId,
        public string|null $branchName,
        public StaffLinkedUserData|null $user,
        public CarbonImmutable|null $createdAt,
        public string|null $staffNumber,
        /** active, suspended or terminated; only active staff may raise payment requests */
        public string $status,
        public string|null $hiredOn,
        public string|null $terminatedOn,
        /** Whether eazi-hr owns the staff member's details, so the form shows them read-only. */
        public bool $managedInEaziHr,
    ) {}

    /**
     * Expects `department`, `branch` and `user` to be loaded.
     *
     * @param Staff $staff
     */
    public static function fromModel(Staff $staff): self
    {
        [$phoneCountry, $phoneNumber] = PhoneNumberFormatter::split($staff->phone);

        return new self(
            id: $staff->id,
            firstName: $staff->first_name,
            lastName: $staff->last_name,
            fullName: $staff->full_name,
            email: $staff->email,
            phone: $staff->phone,
            phoneCountry: $phoneCountry,
            phoneNumber: $phoneNumber,
            departmentId: $staff->department_id,
            departmentName: $staff->department?->name,
            positionId: $staff->position_id,
            branchId: $staff->branch_id,
            branchName: $staff->branch?->name,
            user: $staff->user !== null ? StaffLinkedUserData::fromModel($staff->user) : null,
            createdAt: $staff->created_at?->toImmutable(),
            staffNumber: $staff->staff_number,
            status: $staff->status->value,
            hiredOn: $staff->hired_on?->toDateString(),
            terminatedOn: $staff->terminated_on?->toDateString(),
            managedInEaziHr: $staff->isLinkedToEaziHr(),
        );
    }
}

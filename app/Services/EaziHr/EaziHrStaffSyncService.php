<?php

declare(strict_types=1);

namespace App\Services\EaziHr;

use App\DTOs\Tenant\StaffDto;
use App\Enums\Tenant\EmploymentStatus;
use App\Exceptions\EaziHrStaffConflictException;
use App\Models\Tenant\Branch;
use App\Models\Tenant\Department;
use App\Models\Tenant\Position;
use App\Models\Tenant\Staff;
use App\Services\StaffService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Applies the staff records Eazi HR sends (its docs/integrations/sibling-apps.md, section 2). Eazi HR keeps each staff
 * member's name, contact details, department, position and employment status; Flow Ledger keeps their login and, when
 * Eazi HR names a branch Flow Ledger does not have, their branch: branches here carry a level, a parent, a currency
 * and a cashbook, so one is never made from a name.
 */
class EaziHrStaffSyncService
{
    public function __construct(private readonly StaffService $staff) {}

    /**
     * Links the record to the staff member Eazi HR already sent, or on first sight to the unlinked staff member with
     * the same email, or adds one. A version no newer than the one applied changes nothing.
     *
     * @param string $eaziHrId Eazi HR's id for the staff member, a ULID (kept in upper case)
     * @param array{version: int, first_name: string, last_name: string, email: string|null, phone: string|null,
     *              department: string|null, position: string|null, branch: string|null, status: EmploymentStatus} $record
     *
     * @throws EaziHrStaffConflictException
     * @throws ValidationException when a new staff member has no department or position
     *
     * @return array{staff: Staff, applied: bool}
     */
    public function upsert(string $eaziHrId, array $record): array
    {
        $eaziHrId = strtoupper($eaziHrId);

        return DB::transaction(function () use ($eaziHrId, $record): array {
            $staff = Staff::withTrashed()->where('eazi_hr_id', $eaziHrId)->lockForUpdate()->first();
            if ($staff !== null && $staff->eazi_hr_version !== null && $staff->eazi_hr_version >= $record['version']) {
                return ['staff' => $staff, 'applied' => false];
            }

            $staff ??= $this->unlinkedMatch($eaziHrId, $record['email']);
            $this->assertEmailFree($record['email'], $staff);

            $dto = new StaffDto(
                firstName: $record['first_name'],
                lastName: $record['last_name'],
                email: $record['email'],
                phone: $record['phone'],
                departmentId: $this->departmentId($record['department'], $staff),
                positionId: $this->positionId($record['position'], $staff),
                userId: null,
                branchId: $this->branchId($record['branch'], $staff),
            );

            if ($staff === null) {
                $staff = $this->staff->create($dto);
            } else {
                if ($staff->trashed()) {
                    $staff->restore();
                }
                $this->staff->update($staff, $dto, fromEaziHr: true);
            }

            $staff->forceFill([
                'eazi_hr_id' => $staff->eazi_hr_id ?? $eaziHrId,
                'eazi_hr_version' => $record['version'],
                'employment_status' => $record['status'],
            ])->save();

            return ['staff' => $staff, 'applied' => true];
        });
    }

    /**
     * The staff member with this email that Eazi HR has not sent yet, removed ones included: one added in Flow Ledger
     * before the organisation took its staff from Eazi HR.
     *
     * @param string $eaziHrId
     * @param string|null $email
     *
     * @throws EaziHrStaffConflictException when Eazi HR already sent that staff member under another id
     */
    private function unlinkedMatch(string $eaziHrId, string|null $email): Staff|null
    {
        if ($email === null) {
            return null;
        }

        $match = Staff::withTrashed()->whereRaw('lower(email) = ?', [mb_strtolower($email)])->lockForUpdate()->first();
        if ($match?->eazi_hr_id !== null && $match->eazi_hr_id !== $eaziHrId) {
            throw new EaziHrStaffConflictException('already_linked', "The staff member with {$email} is already linked to another Eazi HR record.");
        }

        return $match;
    }

    /**
     * @param string|null $email
     * @param Staff|null $staff
     *
     * @throws EaziHrStaffConflictException when another staff member already has the email
     */
    private function assertEmailFree(string|null $email, Staff|null $staff): void
    {
        if ($email === null) {
            return;
        }

        $taken = Staff::withTrashed()->whereRaw('lower(email) = ?', [mb_strtolower($email)])
            ->when($staff !== null, static fn($query) => $query->whereKeyNot($staff?->id))
            ->exists();
        if ($taken) {
            throw new EaziHrStaffConflictException('email_taken', "Another staff member in Flow Ledger already has {$email}.");
        }
    }

    /** @throws ValidationException */
    private function departmentId(string|null $name, Staff|null $staff): int
    {
        if ($name === null) {
            return $staff->department_id ?? throw ValidationException::withMessages(['department' => __('eazi_hr.errors.department_required')]);
        }

        $department = Department::withTrashed()->whereRaw('lower(name) = ?', [mb_strtolower($name)])->orderBy('deleted_at', 'desc')->first();
        if ($department?->trashed()) {
            $department->restore();
        }

        return ($department ?? Department::create(['name' => $name]))->id;
    }

    /** @throws ValidationException */
    private function positionId(string|null $name, Staff|null $staff): int
    {
        if ($name === null) {
            return $staff->position_id ?? throw ValidationException::withMessages(['position' => __('eazi_hr.errors.position_required')]);
        }

        $position = Position::withTrashed()->whereRaw('lower(name) = ?', [mb_strtolower($name)])->orderBy('deleted_at', 'desc')->first();
        if ($position?->trashed()) {
            $position->restore();
        }

        return ($position ?? Position::create(['name' => $name]))->id;
    }

    /** The branch Eazi HR names when Flow Ledger has one by that name; otherwise the staff member's own. */
    private function branchId(string|null $name, Staff|null $staff): int|null
    {
        $matched = $name === null ? null : Branch::query()->whereRaw('lower(name) = ?', [mb_strtolower($name)])->value('id');

        return is_int($matched) ? $matched : $staff?->branch_id;
    }
}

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
 * Applies the staff records Eazi HR sends (its docs/integrations/sibling-apps.md, section 4). Eazi HR keeps each staff
 * member's name, contact details, department, position and employment status; Flow Ledger keeps their login and, when
 * Eazi HR names a branch Flow Ledger does not have, their branch: branches here carry a level, a parent, a currency
 * and a cashbook, so one is never made from a name.
 */
class EaziHrStaffSyncService
{
    public function __construct(
        private readonly StaffService $staff,
        private readonly EaziHrConnection $connection,
    ) {}

    /**
     * Applies a staff record from Eazi HR (its docs/integrations/sibling-apps.md, section 4), linked only by id: to the
     * staff member Eazi HR already sent, else to the row Eazi HR names by Flow Ledger's own id (`local_id`), else to a
     * new staff member. A version no newer than the one applied changes nothing.
     *
     * @param string $eaziHrId Eazi HR's id for the staff member, a UUID
     * @param array{version: int, local_id: int|null, first_name: string, last_name: string, email: string|null,
     *              phone: string|null, department: string|null, position: string|null, branch: string|null,
     *              status: EmploymentStatus} $record
     *
     * @throws EaziHrStaffConflictException
     * @throws ValidationException when a new staff member has no department or position
     *
     * @return array{staff: Staff, applied: bool}
     */
    public function upsert(string $eaziHrId, array $record): array
    {
        $this->ensureConnected();

        $eaziHrId = strtolower($eaziHrId);

        return DB::transaction(function () use ($eaziHrId, $record): array {
            $staff = Staff::withTrashed()->where('eazi_hr_id', $eaziHrId)->lockForUpdate()->first();
            if ($staff !== null && $record['local_id'] !== null && $staff->id !== $record['local_id']) {
                throw new EaziHrStaffConflictException('local_id_mismatch', "Eazi HR's staff member is linked to staff {$staff->id} here, not {$record['local_id']}.");
            }
            if ($staff !== null && $staff->eazi_hr_version !== null && $staff->eazi_hr_version >= $record['version']) {
                return ['staff' => $staff, 'applied' => false];
            }

            $staff ??= $record['local_id'] === null ? null : $this->localRow($record['local_id']);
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
                $staff = $this->staff->create($dto, fromEaziHr: true);
            } else {
                if ($staff->trashed()) {
                    $staff->restore();
                }
                $this->staff->update($staff, $dto, fromEaziHr: true);
            }

            $staff->forceFill([
                'eazi_hr_id' => $staff->eazi_hr_id ?? $eaziHrId,
                'eazi_hr_version' => $record['version'],
                'eazi_hr_kept_out' => false,
                'employment_status' => $record['status'],
            ])->save();

            return ['staff' => $staff, 'applied' => true];
        });
    }

    /**
     * Keeps a staff member out of Eazi HR's import, or lets them back in (its docs/integrations/sibling-apps.md,
     * section 3). A kept-out staff member stays here, editable, and does not block syncing.
     *
     * @param int $localId
     * @param bool $keptOut
     *
     * @throws EaziHrStaffConflictException `not_connected`, `local_record_missing`, or `already_linked` for a staff
     *                                      member Eazi HR keeps
     */
    public function keepOut(int $localId, bool $keptOut): Staff
    {
        $this->ensureConnected();

        return DB::transaction(function () use ($localId, $keptOut): Staff {
            $staff = $this->localRow($localId);
            if ($staff->eazi_hr_kept_out !== $keptOut) {
                $staff->forceFill(['eazi_hr_kept_out' => $keptOut])->save();
            }

            return $staff;
        });
    }

    /**
     * Eazi HR writes and reads the staff list only while the organisation is adopting or syncing.
     *
     * @throws EaziHrStaffConflictException `not_connected`
     */
    public function ensureConnected(): void
    {
        if (! $this->connection->managesLinkedStaff()) {
            throw new EaziHrStaffConflictException('not_connected', 'This organisation is not adopting or syncing with Eazi HR.');
        }
    }

    /**
     * The row Eazi HR names by Flow Ledger's own id, removed ones included, when Eazi HR has not linked it yet.
     *
     * @param int $localId
     *
     * @throws EaziHrStaffConflictException `local_record_missing`, or `already_linked` to another Eazi HR id
     */
    private function localRow(int $localId): Staff
    {
        $staff = Staff::withTrashed()->whereKey($localId)->lockForUpdate()->first();
        if ($staff === null) {
            throw new EaziHrStaffConflictException('local_record_missing', "Flow Ledger has no staff {$localId}.");
        }
        if ($staff->eazi_hr_id !== null) {
            throw new EaziHrStaffConflictException('already_linked', "Staff {$localId} is already linked to another Eazi HR record.");
        }

        return $staff;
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

        $holder = Staff::withTrashed()->whereRaw('lower(email) = ?', [mb_strtolower($email)])
            ->when($staff !== null, static fn($query) => $query->whereKeyNot($staff?->id))
            ->value('id');
        if (is_int($holder)) {
            throw new EaziHrStaffConflictException('email_taken', "Staff {$holder} in Flow Ledger already has {$email}.");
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

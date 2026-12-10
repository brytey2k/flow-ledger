<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\Tenant\EaziHrEmployeeDto;
use App\Exceptions\EaziHrConflictException;
use App\Models\Tenant\Branch;
use App\Models\Tenant\Department;
use App\Models\Tenant\Level;
use App\Models\Tenant\Position;
use App\Models\Tenant\Staff;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Applies an employee write from eazi-hr to the staff list (docs/integrations/eazi-hr.md, section 2). Writes are
 * idempotent: one whose version is not newer than the last applied is ignored. On first sight an employee is linked to
 * the unlinked, not deleted staff member with the same email, or a new staff member is created. The staff member's login
 * is left alone, but follows them to a new branch.
 *
 * There is no user behind these writes: activity is logged with no causer, the eazi-hr IAM client that made the write
 * recorded in its properties.
 */
class EaziHrEmployeeSyncService
{
    /** Department and position given to a new staff member when eazi-hr sends none: both are required here. */
    public const string UNASSIGNED = 'Unassigned';

    public function __construct(private readonly UserService $users) {}

    /**
     * @param EaziHrEmployeeDto $employee
     * @param string|null $clientId the eazi-hr IAM client that made the write, for the activity log
     *
     * @throws EaziHrConflictException
     *
     * @return array{staff: Staff, applied: bool}
     */
    public function upsert(EaziHrEmployeeDto $employee, string|null $clientId = null): array
    {
        try {
            return $this->apply($employee, $clientId);
        } catch (UniqueConstraintViolationException) {
            // A concurrent first write for the same employee linked it first; apply this one on top of it.
            return $this->apply($employee, $clientId);
        }
    }

    /**
     * @param EaziHrEmployeeDto $employee
     * @param string|null $clientId
     *
     * @throws EaziHrConflictException
     * @throws UniqueConstraintViolationException when a concurrent write linked the employee first
     *
     * @return array{staff: Staff, applied: bool}
     */
    private function apply(EaziHrEmployeeDto $employee, string|null $clientId): array
    {
        return DB::transaction(function () use ($employee, $clientId): array {
            /** @var Staff|null $staff */
            $staff = Staff::withTrashed()->where('eazi_hr_id', $employee->externalId)->lockForUpdate()->first();

            if ($staff !== null && $staff->eazi_hr_version !== null && $employee->version <= $staff->eazi_hr_version) {
                return ['staff' => $staff, 'applied' => false];
            }

            $isNew = false;
            $linked = false;
            $before = [];
            if ($staff === null) {
                $staff = $this->unlinkedMatch($employee);
                $linked = $staff !== null;
                $before = $staff?->only(['first_name', 'last_name', 'email', 'staff_number']) ?? [];
            }
            if ($staff === null) {
                $staff = new Staff();
                $isNew = true;
            }

            $this->assertEmailIsFree($employee, $staff);

            $oldBranchId = $staff->branch_id;
            $departmentId = $this->departmentId($employee->department) ?? ($isNew ? $this->departmentId(self::UNASSIGNED) : $staff->department_id);
            $positionId = $this->positionId($employee->position) ?? ($isNew ? $this->positionId(self::UNASSIGNED) : $staff->position_id);
            $branchId = $employee->branch === null ? $staff->branch_id : ($this->branchId($employee->branch) ?? $staff->branch_id);

            $staff->fill([
                'first_name' => $employee->firstName,
                'last_name' => $employee->lastName,
                'staff_number' => $employee->staffNumber,
                'email' => $employee->email,
                'phone' => $employee->phone,
                'department_id' => $departmentId,
                'position_id' => $positionId,
                'branch_id' => $branchId,
                'status' => $employee->status,
                'hired_on' => $employee->hiredOn,
                'terminated_on' => $employee->terminatedOn,
                'eazi_hr_id' => $employee->externalId,
                'eazi_hr_version' => $employee->version,
            ]);
            $staff->save();

            if ($staff->trashed()) {
                $staff->restore();
            }

            activity()
                ->performedOn($staff)
                ->causedByAnonymous()
                ->event($isNew ? 'staff.created' : ($linked ? 'staff.linked_to_eazi_hr' : 'staff.updated'))
                ->withProperties([
                    'name' => $staff->full_name,
                    'email' => $staff->email,
                    'source' => 'eazi-hr',
                    'client_id' => $clientId,
                    'eazi_hr_id' => $employee->externalId,
                    'version' => $employee->version,
                    'status' => $employee->status->value,
                    ...($linked ? ['before' => $before] : []),
                ])
                ->log($isNew ? 'Staff member created from eazi-hr' : ($linked ? 'Staff member linked to eazi-hr' : 'Staff member updated from eazi-hr'));

            if ($staff->user_id !== null && $oldBranchId !== $staff->branch_id) {
                $this->users->syncBranch($staff->user_id, $staff->branch_id, $oldBranchId);
                $this->logBranchChange($staff, $oldBranchId, $clientId);
            }

            return ['staff' => $staff->refresh(), 'applied' => true];
        });
    }

    /** Records that an eazi-hr write moved a staff member with a login, and so the login's access, to another branch. */
    private function logBranchChange(Staff $staff, int|null $oldBranchId, string|null $clientId): void
    {
        $names = Branch::withTrashed()->whereKey(array_filter([$oldBranchId, $staff->branch_id]))->pluck('name', 'id');

        activity()
            ->performedOn($staff)
            ->causedByAnonymous()
            ->event('staff.branch_changed')
            ->withProperties([
                'name' => $staff->full_name,
                'user_id' => $staff->user_id,
                'source' => 'eazi-hr',
                'client_id' => $clientId,
                'old' => ['branch_id' => $oldBranchId, 'branch' => $oldBranchId !== null ? $names->get($oldBranchId) : null],
                'new' => ['branch_id' => $staff->branch_id, 'branch' => $staff->branch_id !== null ? $names->get($staff->branch_id) : null],
            ])
            ->log('Branch of a staff member with a login changed from eazi-hr');
    }

    /**
     * The staff member eazi-hr's employee is on first sight: the one with the same email, case-insensitively. A deleted
     * staff member is never linked: their email then answers email_taken, for someone here to sort out.
     *
     * @param EaziHrEmployeeDto $employee
     *
     * @throws EaziHrConflictException when that staff member is already linked to another employee
     */
    private function unlinkedMatch(EaziHrEmployeeDto $employee): Staff|null
    {
        if ($employee->email === null) {
            return null;
        }

        /** @var Staff|null $match */
        $match = Staff::query()
            ->whereRaw('lower(email) = ?', [mb_strtolower($employee->email)])
            ->lockForUpdate()
            ->first();

        if ($match !== null && $match->eazi_hr_id !== null) {
            throw new EaziHrConflictException('already_linked', 'The staff member with this email is already linked to another eazi-hr employee.');
        }

        return $match;
    }

    /** @throws EaziHrConflictException when another staff member already has the email */
    private function assertEmailIsFree(EaziHrEmployeeDto $employee, Staff $staff): void
    {
        if ($employee->email === null) {
            return;
        }

        $taken = Staff::withTrashed()
            ->whereRaw('lower(email) = ?', [mb_strtolower($employee->email)])
            ->when($staff->exists, static fn($query) => $query->whereKeyNot($staff->getKey()))
            ->exists();

        if ($taken) {
            throw new EaziHrConflictException('email_taken', 'Another staff member already has this email.');
        }
    }

    private function departmentId(string|null $name): int|null
    {
        if ($name === null) {
            return null;
        }

        /** @var Department|null $department */
        $department = Department::withTrashed()->whereRaw('lower(name) = ?', [mb_strtolower($name)])->orderBy('deleted_at')->first();
        if ($department === null) {
            $department = Department::create(['name' => $name]);
            $this->logCreated($department, 'department.created', 'Department created from eazi-hr');
        } elseif ($department->trashed()) {
            $department->restore();
        }

        return $department->id;
    }

    private function positionId(string|null $name): int|null
    {
        if ($name === null) {
            return null;
        }

        /** @var Position|null $position */
        $position = Position::withTrashed()->whereRaw('lower(name) = ?', [mb_strtolower($name)])->orderBy('deleted_at')->first();
        if ($position === null) {
            $position = Position::create(['name' => $name]);
            $this->logCreated($position, 'position.created', 'Position created from eazi-hr');
        } elseif ($position->trashed()) {
            $position->restore();
        }

        return $position->id;
    }

    /**
     * A branch eazi-hr names that does not exist yet is added at the top of the branch tree, on the first level and
     * without a currency, for an administrator to place. Null when there is no level to add it on.
     *
     * @param string $name
     */
    private function branchId(string $name): int|null
    {
        /** @var Branch|null $branch */
        $branch = Branch::query()->whereRaw('lower(name) = ?', [mb_strtolower($name)])->first();
        if ($branch !== null) {
            return $branch->id;
        }

        $level = Level::query()->orderBy('position')->first();
        if ($level === null) {
            return null;
        }

        $maxPosition = Branch::query()->whereNull('parent_id')->max('position');
        $branch = new Branch(['name' => $name, 'level_id' => $level->id]);
        $branch->position = (is_int($maxPosition) ? $maxPosition : -1) + 1;
        $branch->save();
        $this->logCreated($branch, 'branch.created', 'Branch created from eazi-hr');

        return $branch->id;
    }

    private function logCreated(Branch|Department|Position $model, string $event, string $description): void
    {
        activity()
            ->performedOn($model)
            ->causedByAnonymous()
            ->event($event)
            ->withProperties(['name' => $model->name, 'source' => 'eazi-hr'])
            ->log($description);
    }
}

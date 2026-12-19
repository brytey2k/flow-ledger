<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\Tenant\StaffDto;
use App\Enums\Tenant\PermissionKey;
use App\Exceptions\StaffHiredInEaziHrException;
use App\Models\Tenant\Staff;
use App\Models\Tenant\User;
use App\Services\EaziHr\EaziHrConnection;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class StaffService
{
    public function __construct(
        private readonly UserService $userService,
        private readonly BranchScopeService $branchScope,
        private readonly PhoneAccountService $phoneAccounts,
        private readonly EaziHrConnection $eaziHr,
    ) {}

    /**
     * @param StaffDto $dto
     * @param Model|null $actor
     * @param bool $fromEaziHr whether the staff member is one Eazi HR sent
     *
     * @throws AuthorizationException
     * @throws StaffHiredInEaziHrException while the organisation hires in Eazi HR
     */
    public function create(StaffDto $dto, Model|null $actor = null, bool $fromEaziHr = false): Staff
    {
        if (! $fromEaziHr && $this->eaziHr->hiresInEaziHr()) {
            throw new StaffHiredInEaziHrException();
        }

        $this->authorizeBranch($dto, $actor);
        $this->authorizeLoginCreation($dto, $actor);

        return DB::transaction(function () use ($dto, $actor): Staff {
            $userId = $dto->userId;

            if ($dto->newUser !== null) {
                $user = $this->userService->create($dto->newUser, $actor);
                $userId = $user->id;
            }

            $staff = Staff::create([
                'first_name' => $dto->firstName,
                'last_name' => $dto->lastName,
                'email' => $dto->email,
                'phone' => $dto->phone,
                'department_id' => $dto->departmentId,
                'position_id' => $dto->positionId,
                'user_id' => $userId,
                'branch_id' => $dto->branchId,
            ]);

            activity()
                ->performedOn($staff)
                ->causedBy($actor)
                ->event('staff.created')
                ->withProperties(['name' => $staff->full_name, 'email' => $staff->email])
                ->log('Staff member created');

            return $staff;
        });
    }

    /**
     * The details Eazi HR keeps for a staff member it manages are only changed by Eazi HR's own records: from the form
     * they stay as they are.
     *
     * @param Staff $staff
     * @param StaffDto $dto
     * @param Model|null $actor
     * @param bool $fromEaziHr whether the change is a record Eazi HR sent
     *
     * @throws AuthorizationException
     */
    public function update(Staff $staff, StaffDto $dto, Model|null $actor = null, bool $fromEaziHr = false): void
    {
        if ($staff->isManagedByEaziHr() && ! $fromEaziHr) {
            $dto = new StaffDto(
                firstName: $staff->first_name,
                lastName: $staff->last_name,
                email: $staff->email,
                phone: $staff->phone,
                departmentId: $staff->department_id,
                positionId: $staff->position_id,
                userId: $dto->userId,
                branchId: $dto->branchId,
                newUser: $dto->newUser,
            );
        }

        if ($staff->branch_id !== $dto->branchId) {
            $this->authorizeBranch($dto, $actor);

            if ($actor instanceof User && $staff->user_id === $actor->id) {
                throw new AuthorizationException(__('You cannot move your own staff record to another branch.'));
            }
        }

        if ($staff->user_id === null) {
            $this->authorizeLoginCreation($dto, $actor);
        }

        DB::transaction(function () use ($staff, $dto, $actor): void {
            $userId = $staff->user_id;
            $oldBranchId = $staff->branch_id;

            if ($userId === null) {
                if ($dto->newUser !== null) {
                    $user = $this->userService->create($dto->newUser, $actor);
                    $userId = $user->id;
                } elseif ($dto->userId !== null) {
                    $userId = $dto->userId;
                }
            }

            $staff->update([
                'first_name' => $dto->firstName,
                'last_name' => $dto->lastName,
                'email' => $dto->email,
                'phone' => $dto->phone,
                'department_id' => $dto->departmentId,
                'position_id' => $dto->positionId,
                'user_id' => $userId,
                'branch_id' => $dto->branchId,
            ]);

            if ($userId !== null && $oldBranchId !== $dto->branchId) {
                $this->userService->syncBranch($userId, $dto->branchId, $oldBranchId);
            }

            activity()
                ->performedOn($staff)
                ->causedBy($actor)
                ->event('staff.updated')
                ->withProperties(['name' => $staff->full_name, 'email' => $staff->email])
                ->log('Staff member updated');
        });

        $this->forgetChangedPhone($staff);
    }

    /** Corrects a badly stored number, or removes it, on behalf of a landlord admin. */
    public function correctPhone(Staff $staff, string|null $phone, string $landlordActor): void
    {
        DB::transaction(function () use ($staff, $phone, $landlordActor): void {
            $oldPhone = $staff->phone;
            $staff->update(['phone' => $phone]);

            activity()
                ->performedOn($staff)
                ->event('staff.phone_corrected')
                ->withProperties(['name' => $staff->full_name, 'old_phone' => $oldPhone, 'new_phone' => $phone, 'by_landlord' => $landlordActor])
                ->log('Staff phone number corrected by a system administrator');
        });

        $this->forgetChangedPhone($staff);
    }

    /** @throws AuthorizationException for a staff member Eazi HR manages, who leaves by being terminated there */
    public function delete(Staff $staff, Model|null $actor = null): void
    {
        if ($staff->isManagedByEaziHr()) {
            throw new AuthorizationException(__('eazi_hr.errors.cannot_delete_managed_staff'));
        }

        DB::transaction(function () use ($staff, $actor): void {
            activity()
                ->performedOn($staff)
                ->causedBy($actor)
                ->event('staff.deleted')
                ->withProperties(['name' => $staff->full_name, 'email' => $staff->email])
                ->log('Staff member deleted');

            $staff->delete();
        });

        if ($staff->user_id !== null) {
            $this->phoneAccounts->forgetUser($staff->user_id);
        }
    }

    /** A new number has to be activated again before it can be used to dial in. */
    private function forgetChangedPhone(Staff $staff): void
    {
        if ($staff->user_id !== null && $staff->wasChanged('phone')) {
            $this->phoneAccounts->forgetUser($staff->user_id);
        }
    }

    /** The destination branch must be one the acting user may work in. */
    private function authorizeBranch(StaffDto $dto, Model|null $actor): void
    {
        if ($actor instanceof User && $dto->branchId !== null && ! in_array($dto->branchId, $this->branchScope->allowedBranchIds($actor), true)) {
            throw new AuthorizationException(__('You cannot place staff in a branch outside your access.'));
        }
    }

    /** Creating a login from the staff form needs the same permission as creating a user. */
    private function authorizeLoginCreation(StaffDto $dto, Model|null $actor): void
    {
        if ($dto->newUser !== null && $actor instanceof User && ! $actor->can(PermissionKey::CreateUser->value)) {
            throw new AuthorizationException(__('You do not have permission to create user accounts.'));
        }
    }
}

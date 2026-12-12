<?php

declare(strict_types=1);

uses(Tests\TenantAppTestCase::class);
use App\Enums\Tenant\StaffStatus;
use App\Models\Tenant\Department;
use App\Models\Tenant\Staff;
use App\Models\Tenant\User;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

function linkedStaffForReadOnlyTest(): Staff
{
    return Staff::factory()->withBranch(test()->branch)->create([
        'first_name' => 'Ama',
        'last_name' => 'Mensah',
        'email' => 'ama.readonly@example.com',
        'eazi_hr_id' => (string) Str::ulid(),
        'eazi_hr_version' => 3,
    ]);
}

test('the edit page marks a linked staff member as managed in eazi-hr', function () {
    $staff = linkedStaffForReadOnlyTest();

    $this->actingAs($this->user)
        ->get(route('staff.edit', $staff))
        ->assertInertia(fn(Assert $page) => $page->where('staff.managedInEaziHr', true)->where('staff.status', 'active'));
});
test('the details eazi-hr owns are not changed from the staff form', function () {
    $staff = linkedStaffForReadOnlyTest();
    $otherDepartment = Department::factory()->create();

    $this->actingAs($this->user)
        ->put(route('staff.update', $staff), [
            'first_name' => 'Changed',
            'last_name' => 'Name',
            'email' => 'changed.readonly@example.com',
            'department_id' => $otherDepartment->id,
            'position_id' => $staff->position_id,
            'status' => 'terminated',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('staff.index'));

    $staff->refresh();
    expect($staff->first_name)->toBe('Ama')
        ->and($staff->last_name)->toBe('Mensah')
        ->and($staff->email)->toBe('ama.readonly@example.com')
        ->and($staff->department_id)->not->toBe($otherDepartment->id)
        ->and($staff->status)->toBe(StaffStatus::Active);
});
test('a login can still be linked to a staff member managed in eazi-hr, without sending their details', function () {
    $staff = linkedStaffForReadOnlyTest();
    $login = User::factory()->create();

    $this->actingAs($this->user)
        ->put(route('staff.update', $staff), ['user_action' => 'link', 'user_id' => $login->id])
        ->assertSessionHasNoErrors();

    expect($staff->refresh()->user_id)->toBe($login->id)
        ->and($staff->first_name)->toBe('Ama');
});
test('a staff member managed in eazi-hr cannot be deleted here', function () {
    $staff = linkedStaffForReadOnlyTest();

    $this->actingAs($this->user)
        ->delete(route('staff.destroy', $staff))
        ->assertRedirect(route('staff.show', $staff))
        ->assertSessionHas('error');

    expect(Staff::query()->whereKey($staff->id)->exists())->toBeTrue();
});
test('an unlinked staff member\'s status can be changed from the form', function () {
    $staff = Staff::factory()->withBranch($this->branch)->create();

    $this->actingAs($this->user)
        ->put(route('staff.update', $staff), [
            'first_name' => $staff->first_name,
            'last_name' => $staff->last_name,
            'department_id' => $staff->department_id,
            'position_id' => $staff->position_id,
            'branch_id' => $this->branch->id,
            'status' => 'suspended',
        ])
        ->assertSessionHasNoErrors();

    expect($staff->refresh()->status)->toBe(StaffStatus::Suspended);
});
test('staff who are not active cannot raise new payment requests', function (StaffStatus $status) {
    Staff::factory()->withUser($this->user)->withBranch($this->branch)->create(['status' => $status]);

    $this->actingAs($this->user)
        ->get(route('payment-requests.create'))
        ->assertRedirect(route('payment-requests.index'))
        ->assertSessionHas('error', __('flash.requests.staff_not_active'));

    $this->actingAs($this->user)
        ->post(route('payment-requests.store'), [
            'type' => 'advance',
            'items' => [['description' => 'Fuel', 'amount' => '100.00']],
        ])
        ->assertForbidden();
})->with([
    'suspended' => [StaffStatus::Suspended],
    'terminated' => [StaffStatus::Terminated],
]);

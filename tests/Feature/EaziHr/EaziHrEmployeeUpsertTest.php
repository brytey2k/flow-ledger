<?php

declare(strict_types=1);

uses(Tests\TenantAppTestCase::class);
use App\Enums\Tenant\StaffStatus;
use App\Features\EaziHrIntegration;
use App\Models\Tenant\Branch;
use App\Models\Tenant\Department;
use App\Models\Tenant\Position;
use App\Models\Tenant\Staff;
use App\Models\Tenant\User;
use App\Services\EaziHrClientTokenVerifier;
use App\Services\SettingsService;
use Illuminate\Support\Str;
use Laravel\Pennant\Feature;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    $this->tenant->forceFill(['idp_tenant_id' => (string) Str::uuid()])->save();
    $this->mock(EaziHrClientTokenVerifier::class, fn($mock) => $mock->shouldReceive('verify')->andReturn('eazi-hr-client'));

    Feature::for($this->tenant)->activate(EaziHrIntegration::class);
    app(SettingsService::class)->setEaziHrIntegrationSettings(['enabled' => true, 'client_id' => 'eazi-hr-client', 'base_url' => null]);

    $this->externalId = (string) Str::ulid();
});
afterEach(function () {
    Feature::for($this->tenant)->forget(EaziHrIntegration::class);
});

/**
 * @param array<string, mixed> $overrides
 *
 * @return array<string, mixed>
 */
function eaziHrEmployeePayload(array $overrides = []): array
{
    return [
        'version' => 7,
        'staff_number' => 'EMP-0042',
        'first_name' => 'Ama',
        'last_name' => 'Mensah',
        'other_names' => null,
        'email' => 'ama.upsert@example.com',
        'phone' => '+233244000000',
        'department' => 'Finance',
        'position' => 'Accounts Officer',
        'branch' => 'Head Office Upsert',
        'hired_on' => '2025-03-01',
        'terminated_on' => null,
        'status' => 'active',
        ...$overrides,
    ];
}

/** @param array<string, mixed> $overrides */
function putEaziHrEmployee(array $overrides = [], string|null $externalId = null): Illuminate\Testing\TestResponse
{
    return test()->putJson(
        '/api/v1/integrations/eazi-hr/employees/' . ($externalId ?? test()->externalId),
        eaziHrEmployeePayload($overrides),
        ['Authorization' => 'Bearer token'],
    );
}

test('a new employee becomes a staff member, with department, position and branch created by name', function () {
    $response = putEaziHrEmployee();

    $response->assertOk()
        ->assertJsonPath('applied', true)
        ->assertJsonPath('data.external_id', $this->externalId)
        ->assertJsonPath('data.version', 7)
        ->assertJsonPath('data.department', 'Finance')
        ->assertJsonPath('data.status', 'active');

    $staff = Staff::query()->where('eazi_hr_id', $this->externalId)->sole();
    expect($staff->only(['first_name', 'last_name', 'staff_number', 'email', 'phone']))
        ->toBe(['first_name' => 'Ama', 'last_name' => 'Mensah', 'staff_number' => 'EMP-0042', 'email' => 'ama.upsert@example.com', 'phone' => '+233244000000'])
        ->and($staff->eazi_hr_version)->toBe(7)
        ->and($staff->status)->toBe(StaffStatus::Active)
        ->and($staff->hired_on?->toDateString())->toBe('2025-03-01')
        ->and($staff->department?->name)->toBe('Finance')
        ->and($staff->position?->name)->toBe('Accounts Officer')
        ->and($staff->branch?->name)->toBe('Head Office Upsert')
        ->and($staff->branch?->parent_id)->toBeNull();
});
test('department, position and branch are matched by name whatever the case', function () {
    $department = Department::factory()->create(['name' => 'Finance Match']);
    $position = Position::factory()->create(['name' => 'Accounts Officer Match']);
    $branch = Branch::factory()->create(['name' => 'Kumasi Match', 'level_id' => $this->level->id]);

    putEaziHrEmployee(['department' => 'FINANCE match', 'position' => 'accounts officer match', 'branch' => 'kumasi MATCH'])->assertOk();

    $staff = Staff::query()->where('eazi_hr_id', $this->externalId)->sole();
    expect($staff->department_id)->toBe($department->id)
        ->and($staff->position_id)->toBe($position->id)
        ->and($staff->branch_id)->toBe($branch->id)
        ->and(Department::query()->whereRaw('lower(name) = ?', ['finance match'])->count())->toBe(1);
});
test('a write whose version is not newer is ignored and answers the current state', function (int $version) {
    putEaziHrEmployee(['version' => 7, 'first_name' => 'Ama'])->assertOk();

    putEaziHrEmployee(['version' => $version, 'first_name' => 'Stale'])
        ->assertOk()
        ->assertJsonPath('applied', false)
        ->assertJsonPath('data.first_name', 'Ama')
        ->assertJsonPath('data.version', 7);

    expect(Staff::query()->where('eazi_hr_id', $this->externalId)->sole()->first_name)->toBe('Ama');
})->with([
    'the same version' => [7],
    'an older version' => [3],
]);
test('a newer version updates the staff member', function () {
    putEaziHrEmployee(['version' => 7])->assertOk();

    putEaziHrEmployee(['version' => 8, 'last_name' => 'Owusu', 'status' => 'terminated', 'terminated_on' => '2026-12-31'])
        ->assertOk()
        ->assertJsonPath('applied', true);

    $staff = Staff::query()->where('eazi_hr_id', $this->externalId)->sole();
    expect($staff->last_name)->toBe('Owusu')
        ->and($staff->eazi_hr_version)->toBe(8)
        ->and($staff->status)->toBe(StaffStatus::Terminated)
        ->and($staff->terminated_on?->toDateString())->toBe('2026-12-31');
});
test('an unlinked staff member with the same email is linked on first sight, keeping their login', function () {
    $login = User::factory()->create();
    $existing = Staff::factory()->create(['email' => 'Ama.Upsert@Example.com', 'user_id' => $login->id, 'first_name' => 'Old']);

    putEaziHrEmployee()->assertOk()->assertJsonPath('data.staff_id', $existing->id)->assertJsonPath('data.has_login', true);

    $existing->refresh();
    expect($existing->eazi_hr_id)->toBe($this->externalId)
        ->and($existing->first_name)->toBe('Ama')
        ->and($existing->user_id)->toBe($login->id)
        ->and(Staff::query()->where('eazi_hr_id', $this->externalId)->count())->toBe(1);
});
test('linking a staff member to eazi-hr is logged, with the integration as the cause', function () {
    $existing = Staff::factory()->create(['email' => 'ama.upsert@example.com', 'first_name' => 'Old']);

    putEaziHrEmployee()->assertOk();

    $entry = Activity::query()->where('event', 'staff.linked_to_eazi_hr')->sole();
    expect($entry->subject_id)->toBe($existing->id)
        ->and($entry->causer_id)->toBeNull()
        ->and($entry->properties->get('source'))->toBe('eazi-hr')
        ->and($entry->properties->get('client_id'))->toBe('eazi-hr-client')
        ->and($entry->properties->get('eazi_hr_id'))->toBe($this->externalId)
        ->and($entry->properties->get('before'))->toMatchArray(['first_name' => 'Old', 'email' => 'ama.upsert@example.com']);
});
test('a deleted staff member with the same email is never linked', function () {
    $deleted = Staff::factory()->create(['email' => 'ama.upsert@example.com', 'first_name' => 'Old']);
    $deleted->delete();

    putEaziHrEmployee()->assertStatus(409)->assertJsonPath('code', 'email_taken');

    $deleted = Staff::withTrashed()->findOrFail($deleted->id);
    expect($deleted->trashed())->toBeTrue()
        ->and($deleted->eazi_hr_id)->toBeNull()
        ->and($deleted->first_name)->toBe('Old')
        ->and(Activity::query()->where('event', 'staff.linked_to_eazi_hr')->exists())->toBeFalse();
});
test('moving a staff member with a login to another branch is logged, old to new', function () {
    $login = User::factory()->create();
    putEaziHrEmployee(['version' => 1, 'branch' => 'Kumasi Upsert'])->assertOk();
    $staff = Staff::query()->where('eazi_hr_id', $this->externalId)->sole();
    $staff->update(['user_id' => $login->id]);
    $oldBranch = Branch::query()->where('name', 'Kumasi Upsert')->sole();

    putEaziHrEmployee(['version' => 2, 'branch' => 'Tamale Upsert'])->assertOk();

    $newBranch = Branch::query()->where('name', 'Tamale Upsert')->sole();
    $entry = Activity::query()->where('event', 'staff.branch_changed')->sole();
    expect($login->refresh()->branch_id)->toBe($newBranch->id)
        ->and($entry->subject_id)->toBe($staff->id)
        ->and($entry->causer_id)->toBeNull()
        ->and($entry->properties->get('user_id'))->toBe($login->id)
        ->and($entry->properties->get('client_id'))->toBe('eazi-hr-client')
        ->and($entry->properties->get('old'))->toBe(['branch_id' => $oldBranch->id, 'branch' => 'Kumasi Upsert'])
        ->and($entry->properties->get('new'))->toBe(['branch_id' => $newBranch->id, 'branch' => 'Tamale Upsert']);
});
test('a branch change for a staff member without a login is not logged as one', function () {
    putEaziHrEmployee(['version' => 1, 'branch' => 'Kumasi Upsert'])->assertOk();
    putEaziHrEmployee(['version' => 2, 'branch' => 'Tamale Upsert'])->assertOk();

    expect(Activity::query()->where('event', 'staff.branch_changed')->exists())->toBeFalse();
});
test('a staff member with the same email already linked to another employee is a conflict', function () {
    $other = Staff::factory()->create(['email' => 'ama.upsert@example.com', 'eazi_hr_id' => (string) Str::ulid(), 'eazi_hr_version' => 1]);

    putEaziHrEmployee()->assertStatus(409)->assertJsonPath('code', 'already_linked');

    expect($other->refresh()->first_name)->not->toBe('Ama')
        ->and(Staff::query()->where('eazi_hr_id', $this->externalId)->exists())->toBeFalse();
});
test('changing a linked employee\'s email to another staff member\'s is a conflict', function () {
    Staff::factory()->create(['email' => 'taken.upsert@example.com']);
    putEaziHrEmployee(['version' => 1])->assertOk();

    putEaziHrEmployee(['version' => 2, 'email' => 'taken.upsert@example.com'])->assertStatus(409)->assertJsonPath('code', 'email_taken');
});
test('missing department and position on a new employee fall back to Unassigned, and are kept on later writes', function () {
    putEaziHrEmployee(['version' => 1, 'department' => null, 'position' => null, 'branch' => null])->assertOk();

    $staff = Staff::query()->where('eazi_hr_id', $this->externalId)->sole();
    expect($staff->department?->name)->toBe('Unassigned')
        ->and($staff->position?->name)->toBe('Unassigned')
        ->and($staff->branch_id)->toBeNull();

    putEaziHrEmployee(['version' => 2, 'department' => 'Finance'])->assertOk();
    putEaziHrEmployee(['version' => 3, 'department' => null])->assertOk();

    expect($staff->refresh()->department?->name)->toBe('Finance');
});
test('invalid writes are refused with validation errors', function (array $overrides, string $field) {
    putEaziHrEmployee($overrides)->assertUnprocessable()->assertJsonValidationErrors($field);
})->with([
    'no version' => [['version' => null], 'version'],
    'a zero version' => [['version' => 0], 'version'],
    'an unknown status' => [['status' => 'retired'], 'status'],
    'no first name' => [['first_name' => ''], 'first_name'],
    'a bad email' => [['email' => 'not-an-email'], 'email'],
    'a bad date' => [['hired_on' => '01/03/2025'], 'hired_on'],
]);
test('an external id that is not a ULID is refused', function () {
    putEaziHrEmployee([], 'not-a-ulid')->assertUnprocessable()->assertJsonValidationErrors('external_id');
});
test('a staff member deleted here is restored when eazi-hr writes to them again', function () {
    putEaziHrEmployee(['version' => 1])->assertOk();
    Staff::query()->where('eazi_hr_id', $this->externalId)->sole()->delete();

    putEaziHrEmployee(['version' => 2])->assertOk();

    expect(Staff::query()->where('eazi_hr_id', $this->externalId)->exists())->toBeTrue();
});

<?php

declare(strict_types=1);

uses(Tests\TenantAppTestCase::class);
use App\Enums\Tenant\PermissionKey;
use App\Models\Role;
use App\Models\Tenant\Branch;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Activitylog\Models\Activity;

test('guest is redirected from activity log index', function () {
    $this->get(route('activity-log.index'))->assertRedirect(route('login'));
});
test('user without permission cannot access activity log', function () {
    $this->role->revokePermissionTo(PermissionKey::AccessActivityLog->value);

    $this->actingAs($this->user)
        ->get(route('activity-log.index'))
        ->assertForbidden();
});
test('authorized user can view activity log index', function () {
    $this->actingAs($this->user)
        ->get(route('activity-log.index'))
        ->assertOk()
        ->assertInertia(fn(Assert $page) => $page
            ->component('Tenant/ActivityLog/Index')
            ->has('entries')
            ->has('pagination')
            ->where('filters', ['subjectType' => null, 'event' => null, 'causer' => null]));
});
test('activity log index sends each entry with its subject, causer and details', function () {
    $role = Role::create(['name' => 'index-entry-' . Str::uuid(), 'guard_name' => 'web']);
    $log = activity()
        ->performedOn($role)
        ->causedBy($this->user)
        ->event('role.marked-' . Str::uuid())
        ->withProperties([
            'old_status' => 'pending_approval',
            'new_status' => 'sent_back',
            'comment' => str_repeat('a', 100),
            'reset_via' => 'support',
            'changes' => ['a' => 1],
        ])
        ->log('Role marked');

    $entries = $this->actingAs($this->user)
        ->get(route('activity-log.index', ['event' => $log->event]))
        ->inertiaProps('entries');

    expect($entries)->toHaveCount(1)
        ->and($entries[0])->toMatchArray([
            'id' => $log->id,
            'event' => $log->event,
            'description' => 'Role marked',
            'subjectLabel' => 'Role',
            'subjectId' => $role->id,
            'subjectExists' => true,
            'causer' => ['name' => $this->user->name, 'email' => $this->user->email],
            'oldStatus' => 'Pending Approval',
            'newStatus' => 'Sent Back',
            'comment' => str_repeat('a', 80) . '...',
            'details' => [
                ['label' => 'Reset Via', 'value' => 'support'],
                ['label' => 'Changes', 'value' => '{"a":1}'],
            ],
        ]);
});
test('activity log marks an entry whose subject was deleted and one the system performed', function () {
    $branch = Branch::factory()->create();
    $log = activity()->performedOn($branch)->event('branch.gone-' . Str::uuid())->log('Branch gone');
    $branch->delete();

    $entry = $this->actingAs($this->user)
        ->get(route('activity-log.index', ['event' => $log->event]))
        ->inertiaProps('entries.0');

    expect($entry['subjectExists'])->toBeFalse()
        ->and($entry['causer'])->toBeNull()
        ->and($entry['oldStatus'])->toBeNull()
        ->and($entry['comment'])->toBeNull()
        ->and($entry['details'])->toBe([]);
});
test('activity log index echoes the filters it was given', function () {
    $this->actingAs($this->user)
        ->get(route('activity-log.index', ['subject_type' => 'staff', 'event' => 'staff.created', 'causer' => 'Ama']))
        ->assertInertia(fn(Assert $page) => $page
            ->where('filters', ['subjectType' => 'staff', 'event' => 'staff.created', 'causer' => 'Ama']));
});
test('activity log can be filtered by subject type', function () {
    $this->actingAs($this->user)
        ->get(route('activity-log.index', ['subject_type' => 'payment_request']))
        ->assertOk();
});
test('activity log can be filtered by unknown subject type', function () {
    // An unknown subject_type should not crash — repository ignores it
    $this->actingAs($this->user)
        ->get(route('activity-log.index', ['subject_type' => 'nonexistent_type']))
        ->assertOk();
});
test('activity log can be filtered by event', function () {
    $this->actingAs($this->user)
        ->get(route('activity-log.index', ['event' => 'created']))
        ->assertOk();
});
test('activity log can be filtered by causer', function () {
    $this->actingAs($this->user)
        ->get(route('activity-log.index', ['causer' => $this->user->first_name]))
        ->assertOk();
});
test('activity log can be filtered by all params combined', function () {
    $this->actingAs($this->user)
        ->get(route('activity-log.index', [
            'subject_type' => 'staff',
            'event' => 'updated',
            'causer' => 'Admin',
        ]))
        ->assertOk();
});
test('activity log with empty filter params returns ok', function () {
    // Filled check: empty strings should be treated as absent
    $this->actingAs($this->user)
        ->get(route('activity-log.index', [
            'subject_type' => '',
            'event' => '',
            'causer' => '',
        ]))
        ->assertOk();
});
test('activity log offers every subject type as a filter', function () {
    $subjectTypes = $this->actingAs($this->user)
        ->get(route('activity-log.index'))
        ->inertiaProps('subjectTypes');

    expect($subjectTypes)->toBe([
        ['value' => 'user', 'label' => 'User'],
        ['value' => 'staff', 'label' => 'Staff'],
        ['value' => 'payment_request', 'label' => 'Payment Request'],
        ['value' => 'retirement_request', 'label' => 'Retirement Request'],
        ['value' => 'role', 'label' => 'Role'],
        ['value' => 'branch', 'label' => 'Branch'],
    ]);
});
test('activity log subject labels are in the current language', function () {
    $role = Role::create(['name' => 'fr-label-' . Str::uuid(), 'guard_name' => 'web']);
    $log = activity()->performedOn($role)->event('role.fr-' . Str::uuid())->log('Role created');

    $response = $this->actingAs($this->user)
        ->withSession(['locale' => 'fr'])
        ->get(route('activity-log.index', ['event' => $log->event]));

    expect($response->inertiaProps('subjectTypes.2.label'))->toBe('Demande de paiement')
        ->and($response->inertiaProps('entries.0.subjectLabel'))->toBe(__('activity_log.filters.role', [], 'fr'));
});
test('guest is redirected from activity log show', function () {
    $role = Role::create(['name' => 'show-guest-' . Str::uuid(), 'guard_name' => 'web']);
    $log = activity()->performedOn($role)->event('role.created')->log('Role created');

    $this->get(route('activity-log.show', $log))->assertRedirect(route('login'));
});
test('user without permission cannot view activity log show', function () {
    $this->role->revokePermissionTo(PermissionKey::AccessActivityLog->value);
    $role = Role::create(['name' => 'show-forbidden-' . Str::uuid(), 'guard_name' => 'web']);
    $log = activity()->performedOn($role)->event('role.created')->log('Role created');

    $this->actingAs($this->user)
        ->get(route('activity-log.show', $log))
        ->assertForbidden();
});
test('authorized user can view activity log show', function () {
    $role = Role::create(['name' => 'show-ok-' . Str::uuid(), 'guard_name' => 'web']);
    $log = activity()->performedOn($role)->causedBy($this->user)->event('role.created')->log('Role created');

    $this->actingAs($this->user)
        ->get(route('activity-log.show', $log))
        ->assertOk()
        ->assertInertia(fn(Assert $page) => $page
            ->component('Tenant/ActivityLog/Show')
            ->where('entry.id', $log->id)
            ->where('entry.causer.name', $this->user->name)
            ->where('propertiesJson', null));
});
test('activity log show sends the properties as pretty-printed JSON', function () {
    $role = Role::create(['name' => 'show-props-' . Str::uuid(), 'guard_name' => 'web']);
    $log = activity()->performedOn($role)->withProperties(['reset_via' => 'support'])->event('role.created')->log('Role created');

    $this->actingAs($this->user)
        ->get(route('activity-log.show', $log))
        ->assertInertia(fn(Assert $page) => $page
            ->where('propertiesJson', json_encode(['reset_via' => 'support'], JSON_PRETTY_PRINT)));
});
test('activity log show returns 404 for missing entry', function () {
    $missingId = (Activity::query()->max('id') ?? 0) + 1;

    $this->actingAs($this->user)
        ->get(route('activity-log.show', $missingId))
        ->assertNotFound();
});

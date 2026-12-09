<?php

declare(strict_types=1);

uses(Tests\TenantAppTestCase::class);
use App\Enums\Tenant\PermissionKey;
use App\Models\Tenant\Branch;
use App\Models\Tenant\Cashbook;
use App\Models\Tenant\Currency;
use App\Models\Tenant\Department;
use App\Models\Tenant\Level;
use App\Models\Tenant\Staff;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

function validBranchPayload(Level $level, Currency $currency, Branch|null $parent = null): array
{
    return [
        'name' => 'Test Branch',
        'code' => 'TB-001',
        'level_id' => $level->id,
        'currency_id' => $currency->id,
        'parent_id' => $parent?->id,
    ];
}
test('guest is redirected from index', function () {
    $this->get(route('branches.index'))->assertRedirect(route('login'));
});
test('guest is redirected from create', function () {
    $this->get(route('branches.create'))->assertRedirect(route('login'));
});
test('guest cannot store branch', function () {
    $this->post(route('branches.store'), [])->assertRedirect(route('login'));
});
test('user without access branches cannot view index', function () {
    $this->role->revokePermissionTo(PermissionKey::AccessBranches->value);

    $this->actingAs($this->user)->get(route('branches.index'))->assertForbidden();
});
test('user without access branches cannot view edit form', function () {
    $this->role->revokePermissionTo(PermissionKey::AccessBranches->value);
    $branch = Branch::factory()->create();

    $this->actingAs($this->user)->get(route('branches.edit', $branch))->assertForbidden();
});
test('user without create branch cannot view create form', function () {
    $this->role->revokePermissionTo(PermissionKey::CreateBranch->value);

    $this->actingAs($this->user)->get(route('branches.create'))->assertForbidden();
});
test('user without create branch cannot store', function () {
    $this->role->revokePermissionTo(PermissionKey::CreateBranch->value);

    $this->actingAs($this->user)->post(route('branches.store'), [])->assertForbidden();
});
test('authorized user can view branches index', function () {
    $this->actingAs($this->user)->get(route('branches.index'))
        ->assertOk()
        ->assertInertia(fn(Assert $page) => $page
            ->component('Tenant/Branches/Index')
            ->has('branches')
            ->has('levels')
            ->where('query', null)
            ->where('levelId', null)
            ->where('can', ['create' => true, 'manage' => true, 'accessCashbook' => true]));
});
test('index sends each branch with its level, parent and children count', function () {
    $level = Level::factory()->create(['name' => 'Index Level']);
    $currency = Currency::factory()->create();
    $parent = Branch::factory()->create(['name' => 'Index Parent', 'code' => 'IDX-P', 'level_id' => $level->id, 'currency_id' => $currency->id]);
    $child = Branch::factory()->create(['name' => 'Index Child', 'code' => null, 'level_id' => $level->id, 'currency_id' => $currency->id, 'parent_id' => $parent->id]);

    $branches = collect($this->actingAs($this->user)->get(route('branches.index'))->inertiaProps('branches'))->keyBy('id');

    expect($branches[$parent->id])->toBe([
        'id' => $parent->id,
        'name' => 'Index Parent',
        'code' => 'IDX-P',
        'levelId' => $level->id,
        'levelName' => 'Index Level',
        'currencyId' => $currency->id,
        'parentId' => null,
        'parentName' => null,
        'childrenCount' => 1,
    ])
        ->and($branches[$child->id]['parentName'])->toBe('Index Parent')
        ->and($branches[$child->id]['code'])->toBeNull()
        ->and($branches[$child->id]['childrenCount'])->toBe(0);
});
test('index counts children without a query per branch', function () {
    $countBranchQueries = function (): int {
        $count = 0;
        DB::listen(function ($query) use (&$count): void {
            if (str_contains($query->sql, '"branches"')) {
                $count++;
            }
        });
        $this->actingAs($this->user)->get(route('branches.index'))->assertOk();

        return $count;
    };

    $level = Level::factory()->create();
    $parent = Branch::factory()->create(['level_id' => $level->id]);
    Branch::factory()->create(['level_id' => $level->id, 'parent_id' => $parent->id]);
    $before = $countBranchQueries();

    foreach (range(1, 4) as $ignored) {
        $another = Branch::factory()->create(['level_id' => $level->id]);
        Branch::factory()->create(['level_id' => $level->id, 'parent_id' => $another->id]);
    }

    expect($countBranchQueries())->toBe($before);
});
test('index filters by level and keeps that level chosen in the filter', function () {
    $chosen = Level::factory()->create();
    $kept = Branch::factory()->create(['level_id' => $chosen->id]);
    Branch::factory()->create();

    $this->actingAs($this->user)
        ->get(route('branches.index', ['level_id' => (string) $chosen->id]))
        ->assertInertia(fn(Assert $page) => $page
            ->where('levelId', $chosen->id)
            ->where('branches', fn($branches) => collect($branches)->pluck('id')->all() === [$kept->id]));
});
test('a user without the cashbook permission is not offered the cashbook link', function () {
    $this->role->revokePermissionTo(PermissionKey::AccessCashbook->value);
    $this->role->revokePermissionTo(PermissionKey::CreateBranch->value);

    $this->actingAs($this->user)
        ->get(route('branches.index'))
        ->assertInertia(fn(Assert $page) => $page->where('can', ['create' => false, 'manage' => true, 'accessCashbook' => false]));
});
test('authorized user can view create form', function () {
    $this->actingAs($this->user)->get(route('branches.create'))
        ->assertOk()
        ->assertInertia(fn(Assert $page) => $page
            ->component('Tenant/Branches/Create')
            ->has('options.levels')
            ->has('options.currencies')
            ->has('options.parents'));
});
test('create form labels its choices as the form shows them', function () {
    $level = Level::factory()->create(['name' => 'Label Level', 'position' => 7]);
    $currency = Currency::factory()->create(['name' => 'Label Dollar', 'short_name' => 'LBD']);
    $branch = Branch::factory()->create(['name' => 'Label Branch', 'level_id' => $level->id]);

    $options = $this->actingAs($this->user)->get(route('branches.create'))->inertiaProps('options');

    expect(collect($options['levels'])->firstWhere('value', (string) $level->id)['label'])->toBe('Label Level (Position: 7)')
        ->and(collect($options['currencies'])->firstWhere('value', (string) $currency->id)['label'])->toBe('Label Dollar (LBD)')
        ->and(collect($options['parents'])->firstWhere('value', (string) $branch->id)['label'])->toBe('Label Branch (Label Level)');
});
test('authorized user can store a root branch', function () {
    $level = Level::factory()->create();
    $currency = Currency::factory()->create();

    $this->actingAs($this->user)
        ->post(route('branches.store'), validBranchPayload($level, $currency))
        ->assertRedirect(route('branches.index'));

    $this->assertDatabaseHas('branches', ['name' => 'Test Branch', 'level_id' => $level->id]);
});
test('storing a branch logs activity', function () {
    $level = Level::factory()->create();
    $currency = Currency::factory()->create();

    $this->actingAs($this->user)->post(route('branches.store'), validBranchPayload($level, $currency));

    $this->assertDatabaseHas('activity_log', [
        'subject_type' => 'branch',
        'event' => 'branch.created',
    ]);
});
test('store fails validation when name is missing', function () {
    $level = Level::factory()->create();
    $currency = Currency::factory()->create();

    $payload = validBranchPayload($level, $currency);
    unset($payload['name']);

    $this->actingAs($this->user)
        ->post(route('branches.store'), $payload)
        ->assertSessionHasErrors('name');
});
test('authorized user can view edit form', function () {
    $branch = Branch::factory()->create();

    $this->actingAs($this->user)->get(route('branches.edit', $branch))
        ->assertOk()
        ->assertInertia(fn(Assert $page) => $page
            ->component('Tenant/Branches/Edit')
            ->where('branch.id', $branch->id)
            ->where('branch.levelId', $branch->level_id)
            ->where('descendantsCount', 0)
            ->where('currencyLocked', false)
            ->where('options.parents', fn($parents) => ! collect($parents)->contains('value', (string) $branch->id))
            ->where('can.manage', true));
});
test('edit form warns about descendants and locks the currency once there is a cashbook', function () {
    $level = Level::factory()->create();
    $currency = Currency::factory()->create();
    $branch = Branch::factory()->create(['level_id' => $level->id, 'currency_id' => $currency->id]);
    $child = Branch::factory()->create(['level_id' => $level->id, 'currency_id' => $currency->id, 'parent_id' => $branch->id]);
    Branch::factory()->create(['level_id' => $level->id, 'currency_id' => $currency->id, 'parent_id' => $child->id]);
    Cashbook::create(['branch_id' => $branch->id, 'currency_id' => $currency->id, 'balance' => 0]);

    $this->actingAs($this->user)->get(route('branches.edit', $branch))
        ->assertInertia(fn(Assert $page) => $page
            ->where('descendantsCount', 2)
            ->where('currencyLocked', true)
            ->where('branch.currencyId', $currency->id));
});
test('authorized user can update a branch', function () {
    $level = Level::factory()->create();
    $currency = Currency::factory()->create();
    $branch = Branch::factory()->create(['level_id' => $level->id, 'currency_id' => $currency->id]);

    $payload = validBranchPayload($level, $currency);
    $payload['name'] = 'Updated Branch Name';

    $this->actingAs($this->user)
        ->put(route('branches.update', $branch), $payload)
        ->assertRedirect(route('branches.index'));

    $this->assertDatabaseHas('branches', ['id' => $branch->id, 'name' => 'Updated Branch Name']);
});
test('update rejects currency change once branch has a cashbook', function () {
    $level = Level::factory()->create();
    $currency = Currency::factory()->create();
    $newCurrency = Currency::factory()->create();
    $branch = Branch::factory()->create(['level_id' => $level->id, 'currency_id' => $currency->id]);
    Cashbook::create(['branch_id' => $branch->id, 'currency_id' => $currency->id, 'balance' => 0]);

    $payload = validBranchPayload($level, $newCurrency);

    $response = $this->actingAs($this->user)->put(route('branches.update', $branch), $payload);

    $response->assertSessionHasErrors(['currency_id']);
    $this->assertDatabaseHas('branches', ['id' => $branch->id, 'currency_id' => $currency->id]);
});
test('update allows unrelated field changes when branch has a cashbook', function () {
    $level = Level::factory()->create();
    $currency = Currency::factory()->create();
    $branch = Branch::factory()->create(['level_id' => $level->id, 'currency_id' => $currency->id]);
    Cashbook::create(['branch_id' => $branch->id, 'currency_id' => $currency->id, 'balance' => 0]);

    $payload = validBranchPayload($level, $currency);
    $payload['name'] = 'Renamed With Cashbook';

    $response = $this->actingAs($this->user)->put(route('branches.update', $branch), $payload);

    $response->assertRedirect(route('branches.index'));
    $this->assertDatabaseHas('branches', ['id' => $branch->id, 'name' => 'Renamed With Cashbook', 'currency_id' => $currency->id]);
});
test('update allows currency change when branch has no cashbook', function () {
    $level = Level::factory()->create();
    $currency = Currency::factory()->create();
    $newCurrency = Currency::factory()->create();
    $branch = Branch::factory()->create(['level_id' => $level->id, 'currency_id' => $currency->id]);

    $payload = validBranchPayload($level, $newCurrency);

    $response = $this->actingAs($this->user)->put(route('branches.update', $branch), $payload);

    $response->assertRedirect(route('branches.index'));
    $this->assertDatabaseHas('branches', ['id' => $branch->id, 'currency_id' => $newCurrency->id]);
});
test('updating a branch logs activity', function () {
    $level = Level::factory()->create();
    $currency = Currency::factory()->create();
    $branch = Branch::factory()->create(['level_id' => $level->id, 'currency_id' => $currency->id]);

    $payload = validBranchPayload($level, $currency);
    $payload['name'] = 'Logged Branch Name';

    $this->actingAs($this->user)->put(route('branches.update', $branch), $payload);

    $this->assertDatabaseHas('activity_log', [
        'subject_type' => 'branch',
        'subject_id' => $branch->id,
        'event' => 'branch.updated',
    ]);
});
test('authorized user can delete branch with no staff and no children', function () {
    $branch = Branch::factory()->create();

    $this->actingAs($this->user)
        ->delete(route('branches.destroy', $branch))
        ->assertRedirect(route('branches.index'));

    $this->assertSoftDeleted('branches', ['id' => $branch->id]);
});
test('destroying a branch logs activity', function () {
    $branch = Branch::factory()->create();

    $this->actingAs($this->user)->delete(route('branches.destroy', $branch));

    $this->assertDatabaseHas('activity_log', [
        'subject_type' => 'branch',
        'subject_id' => $branch->id,
        'event' => 'branch.deleted',
    ]);
});
test('cannot delete branch that has staff', function () {
    $branch = Branch::factory()->create();
    $dept = Department::factory()->create();
    Staff::factory()->create(['branch_id' => $branch->id, 'department_id' => $dept->id]);

    $this->actingAs($this->user)
        ->delete(route('branches.destroy', $branch))
        ->assertRedirect()
        ->assertSessionHas('error');

    $this->assertDatabaseHas('branches', ['id' => $branch->id, 'deleted_at' => null]);
});
test('cannot delete branch that has child branches', function () {
    $level = Level::factory()->create();
    $currency = Currency::factory()->create();
    $parent = Branch::factory()->create(['level_id' => $level->id, 'currency_id' => $currency->id]);
    Branch::factory()->create([
        'level_id' => $level->id,
        'currency_id' => $currency->id,
        'parent_id' => $parent->id,
    ]);

    $this->actingAs($this->user)
        ->delete(route('branches.destroy', $parent))
        ->assertRedirect()
        ->assertSessionHas('error');

    $this->assertDatabaseHas('branches', ['id' => $parent->id, 'deleted_at' => null]);
});
test('authorized user can store a child branch', function () {
    $level = Level::factory()->create();
    $currency = Currency::factory()->create();
    $parent = Branch::factory()->create(['level_id' => $level->id, 'currency_id' => $currency->id]);

    $this->actingAs($this->user)
        ->post(route('branches.store'), validBranchPayload($level, $currency, $parent))
        ->assertRedirect(route('branches.index'));

    $this->assertDatabaseHas('branches', ['name' => 'Test Branch', 'parent_id' => $parent->id]);
});
test('update moves branch to new parent', function () {
    $level = Level::factory()->create();
    $currency = Currency::factory()->create();
    $newParent = Branch::factory()->create(['level_id' => $level->id, 'currency_id' => $currency->id]);
    $branch = Branch::factory()->create(['level_id' => $level->id, 'currency_id' => $currency->id]);

    $this->actingAs($this->user)
        ->put(route('branches.update', $branch), [
            'name' => $branch->name,
            'code' => $branch->code,
            'level_id' => $level->id,
            'currency_id' => $currency->id,
            'parent_id' => $newParent->id,
        ])
        ->assertRedirect(route('branches.index'));

    $branch->refresh();
    expect($branch->parent_id)->toEqual($newParent->id);
});
test('update branch to root when parent id is null', function () {
    $level = Level::factory()->create();
    $currency = Currency::factory()->create();
    $parent = Branch::factory()->create(['level_id' => $level->id, 'currency_id' => $currency->id]);
    $child = Branch::factory()->create([
        'level_id' => $level->id,
        'currency_id' => $currency->id,
        'parent_id' => $parent->id,
    ]);

    $this->actingAs($this->user)
        ->put(route('branches.update', $child), [
            'name' => $child->name,
            'code' => $child->code,
            'level_id' => $level->id,
            'currency_id' => $currency->id,
            'parent_id' => null,
        ])
        ->assertRedirect(route('branches.index'));
});

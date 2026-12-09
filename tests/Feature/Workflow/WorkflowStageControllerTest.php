<?php

declare(strict_types=1);

uses(Tests\TenantAppTestCase::class);
use App\Models\Role;
use App\Models\Tenant\PaymentRequest;
use App\Models\Tenant\WorkflowInstance;
use App\Models\Tenant\WorkflowParallelGroup;
use App\Models\Tenant\WorkflowStage;
use App\Models\Tenant\WorkflowTemplate;
use Inertia\Testing\AssertableInertia as Assert;

test('guest is redirected from create form', function () {
    $template = WorkflowTemplate::factory()->create();

    $response = $this->get(route('workflow-templates.stages.create', $template));

    $response->assertRedirect(route('login'));
});
test('user without edit permission cannot access create form', function () {
    $template = WorkflowTemplate::factory()->create();
    $this->role->revokePermissionTo('edit workflow template');

    $response = $this->actingAs($this->user)
        ->get(route('workflow-templates.stages.create', $template));

    $response->assertForbidden();
});
test('user without edit permission cannot store stage', function () {
    $template = WorkflowTemplate::factory()->create();
    $this->role->revokePermissionTo('edit workflow template');

    $response = $this->actingAs($this->user)
        ->post(route('workflow-templates.stages.store', $template), []);

    $response->assertForbidden();
});
test('user without edit permission cannot delete stage', function () {
    $template = WorkflowTemplate::factory()->create();
    $stage = WorkflowStage::factory()->create(['workflow_template_id' => $template->id]);
    $this->role->revokePermissionTo('edit workflow template');

    $response = $this->actingAs($this->user)
        ->delete(route('workflow-templates.stages.destroy', [$template, $stage]));

    $response->assertForbidden();
});
test('create form returns ok with roles and parallel groups', function () {
    $template = WorkflowTemplate::factory()->create();
    WorkflowParallelGroup::factory()->create(['workflow_template_id' => $template->id]);

    $response = $this->actingAs($this->user)
        ->get(route('workflow-templates.stages.create', $template));

    $response->assertOk()->assertInertia(fn(Assert $page) => $page
        ->component('Tenant/WorkflowStages/Create')
        ->where('template.id', $template->id)
        ->has('roles', Role::count())
        ->has('parallelGroups', 1));
});
test('create form exposes existing group members for client side sync check', function () {
    $template = WorkflowTemplate::factory()->create();
    $group = WorkflowParallelGroup::factory()->create(['workflow_template_id' => $template->id]);
    $existing = WorkflowStage::factory()->create([
        'workflow_template_id' => $template->id,
        'parallel_group_id' => $group->id,
        'name' => 'Existing Sibling',
        'display_order' => 4,
    ]);

    $response = $this->actingAs($this->user)
        ->get(route('workflow-templates.stages.create', $template));

    $response->assertInertia(fn(Assert $page) => $page
        ->where('parallelGroups.0.id', $group->id)
        ->where('parallelGroups.0.stages', [[
            'id' => $existing->id,
            'name' => 'Existing Sibling',
            'displayOrder' => 4,
        ]]));
});
test('create page sends stage names with quotes intact', function () {
    $template = WorkflowTemplate::factory()->create();
    $group = WorkflowParallelGroup::factory()->create(['workflow_template_id' => $template->id]);
    WorkflowStage::factory()->create([
        'workflow_template_id' => $template->id,
        'parallel_group_id' => $group->id,
        'name' => 'Manager\'s "Special" Review',
        'display_order' => 1,
    ]);

    $response = $this->actingAs($this->user)
        ->get(route('workflow-templates.stages.create', $template));

    $response->assertOk()->assertInertia(fn(Assert $page) => $page
        ->where('parallelGroups.0.stages.0.name', 'Manager\'s "Special" Review'));
});
test('user can create stage with roles', function () {
    $template = WorkflowTemplate::factory()->create();
    $role = Role::create(['name' => 'approver', 'guard_name' => 'web']);

    $response = $this->actingAs($this->user)
        ->post(route('workflow-templates.stages.store', $template), [
            'name' => 'Finance Review',
            'display_order' => 1,
            'skip_below_amount' => null,
            'parallel_group_id' => null,
            'role_ids' => [$role->id],
        ]);

    $response->assertRedirect(route('workflow-templates.show', $template));
    $response->assertSessionHasNoErrors();

    $stage = WorkflowStage::where('name', 'Finance Review')->firstOrFail();
    $this->assertDatabaseHas('workflow_stages', [
        'workflow_template_id' => $template->id,
        'name' => 'Finance Review',
        'display_order' => 1,
        'allow_document_requests' => true,
    ]);
    $this->assertDatabaseHas('workflow_stage_roles', [
        'workflow_stage_id' => $stage->id,
        'role_id' => $role->id,
    ]);
});
test('user can configure a separate fallback approver role', function () {
    $template = WorkflowTemplate::factory()->create();
    $primaryRole = Role::create(['name' => 'primary_' . uniqid(), 'guard_name' => 'web']);
    $fallbackRole = Role::create(['name' => 'fallback_' . uniqid(), 'guard_name' => 'web']);

    $response = $this->actingAs($this->user)
        ->post(route('workflow-templates.stages.store', $template), [
            'name' => 'Finance Review',
            'display_order' => 1,
            'role_ids' => [$primaryRole->id],
            'fallback_role_ids' => [$fallbackRole->id],
        ]);

    $response->assertSessionHasNoErrors();
    $stage = WorkflowStage::where('name', 'Finance Review')->firstOrFail();
    $this->assertDatabaseHas('workflow_stage_fallback_roles', [
        'workflow_stage_id' => $stage->id,
        'role_id' => $fallbackRole->id,
    ]);
});
test('fallback approver roles cannot overlap primary roles', function () {
    $template = WorkflowTemplate::factory()->create();
    $primaryRole = Role::create(['name' => 'overlap_' . uniqid(), 'guard_name' => 'web']);
    $fallbackRole = Role::create(['name' => 'other_' . uniqid(), 'guard_name' => 'web']);

    $response = $this->actingAs($this->user)
        ->post(route('workflow-templates.stages.store', $template), [
            'name' => 'Finance Review',
            'display_order' => 1,
            'role_ids' => [$primaryRole->id],
            'fallback_role_ids' => [$primaryRole->id, $fallbackRole->id],
        ]);

    $response->assertSessionHasErrors('fallback_role_ids');
});
test('store defaults allow_send_back to true when omitted', function () {
    $template = WorkflowTemplate::factory()->create();
    $role = Role::create(['name' => 'default_send_back_role_' . uniqid(), 'guard_name' => 'web']);

    $this->actingAs($this->user)->post(route('workflow-templates.stages.store', $template), [
        'name' => 'Default Send Back Stage',
        'display_order' => 1,
        'role_ids' => [$role->id],
    ]);

    $stage = WorkflowStage::where('name', 'Default Send Back Stage')->firstOrFail();
    expect($stage->allow_send_back)->toBeTrue();
});
test('store persists allow_send_back false when explicitly unchecked', function () {
    $template = WorkflowTemplate::factory()->create();
    $role = Role::create(['name' => 'no_send_back_role_' . uniqid(), 'guard_name' => 'web']);

    $this->actingAs($this->user)->post(route('workflow-templates.stages.store', $template), [
        'name' => 'Terminal Stage',
        'display_order' => 1,
        'role_ids' => [$role->id],
        'allow_send_back' => '0',
    ]);

    $stage = WorkflowStage::where('name', 'Terminal Stage')->firstOrFail();
    expect($stage->allow_send_back)->toBeFalse();
});
test('update flips allow_send_back to false', function () {
    $template = WorkflowTemplate::factory()->create();
    $stage = WorkflowStage::factory()->create(['workflow_template_id' => $template->id, 'allow_send_back' => true]);
    $role = Role::create(['name' => 'flip_send_back_role_' . uniqid(), 'guard_name' => 'web']);
    $stage->roles()->sync([$role->id]);

    $this->actingAs($this->user)->put(route('workflow-templates.stages.update', [$template, $stage]), [
        'name' => $stage->name,
        'display_order' => $stage->display_order,
        'role_ids' => [$role->id],
        'allow_send_back' => '0',
    ]);

    expect($stage->fresh()->allow_send_back)->toBeFalse();
});
test('forking a template preserves a disallowed allow_send_back flag on the copied stage', function () {
    $template = WorkflowTemplate::factory()->create();
    $lockedStage = WorkflowStage::factory()->create([
        'workflow_template_id' => $template->id,
        'display_order' => 1,
        'allow_send_back' => false,
    ]);
    $role = Role::create(['name' => 'fork_preserve_role_' . uniqid(), 'guard_name' => 'web']);
    $lockedStage->roles()->sync([$role->id]);

    $subject = PaymentRequest::factory()->inWorkflow()->create();
    WorkflowInstance::create([
        'workflow_template_id' => $template->id,
        'workflowable_type' => PaymentRequest::class,
        'workflowable_id' => $subject->id,
        'status' => 'in_progress',
    ]);

    $this->actingAs($this->user)->post(route('workflow-templates.stages.store', $template), [
        'name' => 'New Stage After Fork',
        'display_order' => 2,
        'role_ids' => [$role->id],
    ]);

    $draft = WorkflowTemplate::where('template_group_id', $template->template_group_id)->where('status', 'draft')->firstOrFail();
    $copiedStage = WorkflowStage::where('workflow_template_id', $draft->id)->where('name', $lockedStage->name)->firstOrFail();

    expect($copiedStage->allow_send_back)->toBeFalse();
});
test('store requires name', function () {
    $template = WorkflowTemplate::factory()->create();
    $role = Role::create(['name' => 'approver_b', 'guard_name' => 'web']);

    $response = $this->actingAs($this->user)
        ->post(route('workflow-templates.stages.store', $template), [
            'display_order' => 1,
            'role_ids' => [$role->id],
        ]);

    $response->assertSessionHasErrors('name');
});
test('store requires role ids', function () {
    $template = WorkflowTemplate::factory()->create();

    $response = $this->actingAs($this->user)
        ->post(route('workflow-templates.stages.store', $template), [
            'name' => 'Stage',
            'display_order' => 1,
            'role_ids' => [],
        ]);

    $response->assertSessionHasErrors('role_ids');
});
test('store requires display order', function () {
    $template = WorkflowTemplate::factory()->create();
    $role = Role::create(['name' => 'approver_c', 'guard_name' => 'web']);

    $response = $this->actingAs($this->user)
        ->post(route('workflow-templates.stages.store', $template), [
            'name' => 'Stage',
            'role_ids' => [$role->id],
        ]);

    $response->assertSessionHasErrors('display_order');
});
test('store accepts skip below amount', function () {
    $template = WorkflowTemplate::factory()->create();
    $role = Role::create(['name' => 'approver_d', 'guard_name' => 'web']);

    $response = $this->actingAs($this->user)
        ->post(route('workflow-templates.stages.store', $template), [
            'name' => 'Low Value Stage',
            'display_order' => 1,
            'skip_below_amount' => 500.00,
            'role_ids' => [$role->id],
        ]);

    $response->assertSessionHasNoErrors();
    $this->assertDatabaseHas('workflow_stages', [
        'name' => 'Low Value Stage',
        'skip_below_amount' => 500.00,
    ]);
});
test('store accepts parallel group id', function () {
    $template = WorkflowTemplate::factory()->create();
    $group = WorkflowParallelGroup::factory()->create(['workflow_template_id' => $template->id]);
    $role = Role::create(['name' => 'approver_e', 'guard_name' => 'web']);

    $response = $this->actingAs($this->user)
        ->post(route('workflow-templates.stages.store', $template), [
            'name' => 'Parallel Stage',
            'display_order' => 1,
            'parallel_group_id' => $group->id,
            'role_ids' => [$role->id],
        ]);

    $response->assertSessionHasNoErrors();
    $this->assertDatabaseHas('workflow_stages', [
        'name' => 'Parallel Stage',
        'parallel_group_id' => $group->id,
    ]);
});
test('store syncs display order of existing group members', function () {
    $template = WorkflowTemplate::factory()->create();
    $group = WorkflowParallelGroup::factory()->create(['workflow_template_id' => $template->id]);
    $existing = WorkflowStage::factory()->create([
        'workflow_template_id' => $template->id,
        'parallel_group_id' => $group->id,
        'display_order' => 1,
    ]);
    $role = Role::create(['name' => 'approver_sync', 'guard_name' => 'web']);

    $response = $this->actingAs($this->user)
        ->post(route('workflow-templates.stages.store', $template), [
            'name' => 'New Parallel Sibling',
            'display_order' => 6,
            'parallel_group_id' => $group->id,
            'role_ids' => [$role->id],
        ]);

    $response->assertSessionHasNoErrors();
    $this->assertDatabaseHas('workflow_stages', ['id' => $existing->id, 'display_order' => 6]);
});
test('edit form returns ok with stage data', function () {
    $template = WorkflowTemplate::factory()->create();
    $stage = WorkflowStage::factory()->create(['workflow_template_id' => $template->id]);

    $response = $this->actingAs($this->user)
        ->get(route('workflow-templates.stages.edit', [$template, $stage]));

    $response->assertOk()->assertInertia(fn(Assert $page) => $page
        ->component('Tenant/WorkflowStages/Edit')
        ->where('template.id', $template->id)
        ->where('stage.id', $stage->id)
        ->where('stage.name', $stage->name)
        ->has('roles', Role::count()));
});
test('edit form fills its fields with the stage settings', function () {
    $template = WorkflowTemplate::factory()->create();
    $group = WorkflowParallelGroup::factory()->create(['workflow_template_id' => $template->id]);
    $fallbackRole = Role::create(['name' => 'fallback_' . uniqid(), 'guard_name' => 'web']);
    $stage = WorkflowStage::factory()->create([
        'workflow_template_id' => $template->id,
        'display_order' => 3,
        'skip_below_amount' => 250,
        'parallel_group_id' => $group->id,
        'scope_to_department' => true,
        'scope_to_branch' => false,
        'allow_send_back' => false,
        'allow_document_requests' => true,
    ]);
    $stage->roles()->attach($this->role->id);
    $stage->fallbackRoles()->attach($fallbackRole->id);

    $this->actingAs($this->user)
        ->get(route('workflow-templates.stages.edit', [$template, $stage]))
        ->assertOk()
        ->assertInertia(fn(Assert $page) => $page->where('stage', [
            'id' => $stage->id,
            'name' => $stage->name,
            'displayOrder' => 3,
            'skipBelowAmount' => '250.00',
            'parallelGroupId' => $group->id,
            'roleIds' => [$this->role->id],
            'fallbackRoleIds' => [$fallbackRole->id],
            'scopeToDepartment' => true,
            'scopeToBranch' => false,
            'allowSendBack' => false,
            'allowDocumentRequests' => true,
        ]));
});
test('edit form exposes parallel group stages for client side sync check', function () {
    $template = WorkflowTemplate::factory()->create();
    $group = WorkflowParallelGroup::factory()->create(['workflow_template_id' => $template->id]);
    $stage = WorkflowStage::factory()->create([
        'workflow_template_id' => $template->id,
        'parallel_group_id' => $group->id,
        'display_order' => 2,
    ]);

    $response = $this->actingAs($this->user)
        ->get(route('workflow-templates.stages.edit', [$template, $stage]));

    $response->assertInertia(fn(Assert $page) => $page
        ->has('parallelGroups.0.stages', 1)
        ->where('parallelGroups.0.stages.0.id', $stage->id));
});
test('edit page sends stage names with quotes intact', function () {
    $template = WorkflowTemplate::factory()->create();
    $group = WorkflowParallelGroup::factory()->create(['workflow_template_id' => $template->id]);
    $stage = WorkflowStage::factory()->create([
        'workflow_template_id' => $template->id,
        'parallel_group_id' => $group->id,
        'name' => 'Manager\'s "Special" Review',
        'display_order' => 1,
    ]);

    $response = $this->actingAs($this->user)
        ->get(route('workflow-templates.stages.edit', [$template, $stage]));

    $response->assertOk()->assertInertia(fn(Assert $page) => $page
        ->where('stage.name', 'Manager\'s "Special" Review')
        ->where('parallelGroups.0.stages.0.name', 'Manager\'s "Special" Review'));
});
test('user can update stage and sync roles', function () {
    $template = WorkflowTemplate::factory()->create();
    $stage = WorkflowStage::factory()->create(['workflow_template_id' => $template->id]);
    $oldRole = Role::create(['name' => 'old_role', 'guard_name' => 'web']);
    $newRole = Role::create(['name' => 'new_role', 'guard_name' => 'web']);
    $stage->roles()->sync([$oldRole->id]);

    $response = $this->actingAs($this->user)
        ->put(route('workflow-templates.stages.update', [$template, $stage]), [
            'name' => 'Updated Stage Name',
            'display_order' => 2,
            'skip_below_amount' => null,
            'role_ids' => [$newRole->id],
        ]);

    $response->assertRedirect(route('workflow-templates.show', $template));
    $this->assertDatabaseHas('workflow_stages', ['id' => $stage->id, 'name' => 'Updated Stage Name', 'display_order' => 2]);
    $this->assertDatabaseHas('workflow_stage_roles', ['workflow_stage_id' => $stage->id, 'role_id' => $newRole->id]);
    $this->assertDatabaseMissing('workflow_stage_roles', ['workflow_stage_id' => $stage->id, 'role_id' => $oldRole->id]);
});
test('update syncs display order of other group members', function () {
    $template = WorkflowTemplate::factory()->create();
    $group = WorkflowParallelGroup::factory()->create(['workflow_template_id' => $template->id]);
    $stage = WorkflowStage::factory()->create([
        'workflow_template_id' => $template->id,
        'parallel_group_id' => $group->id,
        'display_order' => 2,
    ]);
    $sibling = WorkflowStage::factory()->create([
        'workflow_template_id' => $template->id,
        'parallel_group_id' => $group->id,
        'display_order' => 2,
    ]);
    $role = Role::create(['name' => 'approver_update_sync', 'guard_name' => 'web']);

    $response = $this->actingAs($this->user)
        ->put(route('workflow-templates.stages.update', [$template, $stage]), [
            'name' => $stage->name,
            'display_order' => 7,
            'parallel_group_id' => $group->id,
            'role_ids' => [$role->id],
        ]);

    $response->assertSessionHasNoErrors();
    $this->assertDatabaseHas('workflow_stages', ['id' => $sibling->id, 'display_order' => 7]);
});
test('store forks new version when template has active instances', function () {
    $template = WorkflowTemplate::factory()->create();
    $role = Role::create(['name' => 'approver_lock', 'guard_name' => 'web']);
    $subject = PaymentRequest::factory()->inWorkflow()->create();
    WorkflowInstance::create([
        'workflow_template_id' => $template->id,
        'workflowable_type' => PaymentRequest::class,
        'workflowable_id' => $subject->id,
        'status' => 'in_progress',
    ]);

    $response = $this->actingAs($this->user)
        ->post(route('workflow-templates.stages.store', $template), [
            'name' => 'New Stage',
            'display_order' => 1,
            'role_ids' => [$role->id],
        ]);

    $this->assertDatabaseCount('workflow_templates', 2);
    $draft = WorkflowTemplate::where('template_group_id', $template->template_group_id)
        ->where('status', 'draft')->firstOrFail();
    $this->assertNotSame($template->id, $draft->id);
    expect($draft->version)->toBe(2);
    $response->assertRedirect(route('workflow-templates.show', $draft));
    $this->assertDatabaseHas('workflow_stages', [
        'workflow_template_id' => $draft->id,
        'name' => 'New Stage',
    ]);
    $this->assertDatabaseMissing('workflow_stages', [
        'workflow_template_id' => $template->id,
        'name' => 'New Stage',
    ]);

    // The original stays the live, is_current version until the draft is explicitly published.
    $template->refresh();
    expect($template->is_current)->toBeTrue();
    expect($draft->is_current)->toBeFalse();
});
test('store edits in place when no active instances', function () {
    $template = WorkflowTemplate::factory()->create();
    $role = Role::create(['name' => 'approver_no_lock', 'guard_name' => 'web']);

    $response = $this->actingAs($this->user)
        ->post(route('workflow-templates.stages.store', $template), [
            'name' => 'New Stage',
            'display_order' => 1,
            'role_ids' => [$role->id],
        ]);

    $this->assertDatabaseCount('workflow_templates', 1);
    $response->assertRedirect(route('workflow-templates.show', $template));
    $this->assertDatabaseHas('workflow_stages', [
        'workflow_template_id' => $template->id,
        'name' => 'New Stage',
    ]);
});
test('update forks new version when template has active instances', function () {
    $template = WorkflowTemplate::factory()->create();
    $stage = WorkflowStage::factory()->create(['workflow_template_id' => $template->id, 'name' => 'Original Stage']);
    $role = Role::create(['name' => 'update_lock_role', 'guard_name' => 'web']);
    $subject = PaymentRequest::factory()->inWorkflow()->create();
    WorkflowInstance::create([
        'workflow_template_id' => $template->id,
        'workflowable_type' => PaymentRequest::class,
        'workflowable_id' => $subject->id,
        'status' => 'in_progress',
    ]);

    $response = $this->actingAs($this->user)
        ->put(route('workflow-templates.stages.update', [$template, $stage]), [
            'name' => 'Renamed Stage',
            'display_order' => 1,
            'role_ids' => [$role->id],
        ]);

    $draft = WorkflowTemplate::where('template_group_id', $template->template_group_id)
        ->where('status', 'draft')->firstOrFail();
    $response->assertRedirect(route('workflow-templates.show', $draft));
    $this->assertDatabaseHas('workflow_stages', [
        'workflow_template_id' => $draft->id,
        'name' => 'Renamed Stage',
    ]);

    // The original stage on the still-live version is untouched — in-flight instances still see it.
    $this->assertDatabaseHas('workflow_stages', [
        'id' => $stage->id,
        'workflow_template_id' => $template->id,
        'name' => 'Original Stage',
    ]);
    expect($template->fresh()->is_current)->toBeTrue();
});
test('update edits in place when no active instances', function () {
    $template = WorkflowTemplate::factory()->create();
    $stage = WorkflowStage::factory()->create(['workflow_template_id' => $template->id]);
    $role = Role::create(['name' => 'update_no_lock_role', 'guard_name' => 'web']);

    $response = $this->actingAs($this->user)
        ->put(route('workflow-templates.stages.update', [$template, $stage]), [
            'name' => 'Renamed In Place',
            'display_order' => 1,
            'role_ids' => [$role->id],
        ]);

    $this->assertDatabaseCount('workflow_templates', 1);
    $response->assertRedirect(route('workflow-templates.show', $template));
    $this->assertDatabaseHas('workflow_stages', ['id' => $stage->id, 'name' => 'Renamed In Place']);
});
test('user can delete stage', function () {
    $template = WorkflowTemplate::factory()->create();
    $stage = WorkflowStage::factory()->create(['workflow_template_id' => $template->id]);

    $response = $this->actingAs($this->user)
        ->delete(route('workflow-templates.stages.destroy', [$template, $stage]));

    $response->assertRedirect(route('workflow-templates.show', $template));
    $this->assertDatabaseMissing('workflow_stages', ['id' => $stage->id]);
});
test('destroy forks new version when template has active instances', function () {
    $template = WorkflowTemplate::factory()->create();
    $stage = WorkflowStage::factory()->create(['workflow_template_id' => $template->id]);
    $subject = PaymentRequest::factory()->inWorkflow()->create();
    WorkflowInstance::create([
        'workflow_template_id' => $template->id,
        'workflowable_type' => PaymentRequest::class,
        'workflowable_id' => $subject->id,
        'status' => 'in_progress',
    ]);

    $response = $this->actingAs($this->user)
        ->delete(route('workflow-templates.stages.destroy', [$template, $stage]));

    $draft = WorkflowTemplate::where('template_group_id', $template->template_group_id)
        ->where('status', 'draft')->firstOrFail();
    $response->assertRedirect(route('workflow-templates.show', $draft));

    // The original stage on the still-live version still exists — in-flight instances still see it.
    $this->assertDatabaseHas('workflow_stages', ['id' => $stage->id, 'workflow_template_id' => $template->id]);
    $this->assertDatabaseMissing('workflow_stages', ['workflow_template_id' => $draft->id, 'name' => $stage->name]);
});
test('destroy forks new version when completed instance history references the stage', function () {
    $template = WorkflowTemplate::factory()->create();
    $stage = WorkflowStage::factory()->create(['workflow_template_id' => $template->id]);
    $subject = PaymentRequest::factory()->advance()->create(['status' => 'approved']);
    $instance = WorkflowInstance::create([
        'workflow_template_id' => $template->id,
        'workflowable_type' => PaymentRequest::class,
        'workflowable_id' => $subject->id,
        'status' => 'completed',
    ]);
    $instanceStage = $instance->instanceStages()->create([
        'workflow_stage_id' => $stage->id,
        'status' => 'approved',
        'started_at' => now()->subMinute(),
        'completed_at' => now(),
    ]);

    $response = $this->actingAs($this->user)
        ->delete(route('workflow-templates.stages.destroy', [$template, $stage]));

    $draft = WorkflowTemplate::where('template_group_id', $template->template_group_id)
        ->where('status', 'draft')->firstOrFail();
    $response->assertRedirect(route('workflow-templates.show', $draft));

    $this->assertDatabaseHas('workflow_stages', ['id' => $stage->id, 'workflow_template_id' => $template->id]);
    $this->assertDatabaseHas('workflow_instance_stages', [
        'id' => $instanceStage->id,
        'workflow_stage_id' => $stage->id,
    ]);
    $this->assertDatabaseMissing('workflow_stages', ['workflow_template_id' => $draft->id, 'name' => $stage->name]);
});
test('repeated structural edits during active instances reuse a single draft', function () {
    $template = WorkflowTemplate::factory()->create();
    $role = Role::create(['name' => 'draft_reuse_role', 'guard_name' => 'web']);
    $subject = PaymentRequest::factory()->inWorkflow()->create();
    WorkflowInstance::create([
        'workflow_template_id' => $template->id,
        'workflowable_type' => PaymentRequest::class,
        'workflowable_id' => $subject->id,
        'status' => 'in_progress',
    ]);

    // First structural edit forks a draft.
    $this->actingAs($this->user)->post(route('workflow-templates.stages.store', $template), [
        'name' => 'Stage One',
        'display_order' => 1,
        'role_ids' => [$role->id],
    ]);

    $draft = WorkflowTemplate::where('template_group_id', $template->template_group_id)
        ->where('status', 'draft')->firstOrFail();

    // A second structural edit made directly on the draft applies in place — no second fork.
    $this->actingAs($this->user)->post(route('workflow-templates.stages.store', $draft), [
        'name' => 'Stage Two',
        'display_order' => 2,
        'role_ids' => [$role->id],
    ]);

    $this->assertDatabaseCount('workflow_templates', 2);
    $this->assertDatabaseHas('workflow_stages', ['workflow_template_id' => $draft->id, 'name' => 'Stage One']);
    $this->assertDatabaseHas('workflow_stages', ['workflow_template_id' => $draft->id, 'name' => 'Stage Two']);
});
test('structural edit against stale original redirects to existing draft instead of forking again', function () {
    $template = WorkflowTemplate::factory()->create();
    $role = Role::create(['name' => 'stale_page_role', 'guard_name' => 'web']);
    $subject = PaymentRequest::factory()->inWorkflow()->create();
    WorkflowInstance::create([
        'workflow_template_id' => $template->id,
        'workflowable_type' => PaymentRequest::class,
        'workflowable_id' => $subject->id,
        'status' => 'in_progress',
    ]);

    $this->actingAs($this->user)->post(route('workflow-templates.stages.store', $template), [
        'name' => 'Stage One',
        'display_order' => 1,
        'role_ids' => [$role->id],
    ]);
    $draft = WorkflowTemplate::where('template_group_id', $template->template_group_id)
        ->where('status', 'draft')->firstOrFail();

    // A second new payment request now attaches to the still-current original, giving it
    // active instances again. A stale request against the original (e.g. a bookmarked page)
    // must redirect to the existing draft instead of creating a second one.
    $response = $this->actingAs($this->user)->post(route('workflow-templates.stages.store', $template), [
        'name' => 'Should Not Be Created',
        'display_order' => 2,
        'role_ids' => [$role->id],
    ]);

    $response->assertRedirect(route('workflow-templates.show', $draft));
    $response->assertSessionHas('warning');
    $this->assertDatabaseCount('workflow_templates', 2);
    $this->assertDatabaseMissing('workflow_stages', ['name' => 'Should Not Be Created']);
});
test('a stage cannot be edited through a different template url', function () {
    $liveTemplate = WorkflowTemplate::factory()->create();
    $liveStage = WorkflowStage::factory()->create(['workflow_template_id' => $liveTemplate->id, 'name' => 'Original']);
    $otherTemplate = WorkflowTemplate::factory()->create();
    $role = Role::create(['name' => 'mismatch_role_' . uniqid(), 'guard_name' => 'web']);

    $this->actingAs($this->user)->put(route('workflow-templates.stages.update', [$otherTemplate, $liveStage]), [
        'name' => 'Hijacked',
        'display_order' => $liveStage->display_order,
        'role_ids' => [$role->id],
    ])->assertNotFound();
    $this->actingAs($this->user)->delete(route('workflow-templates.stages.destroy', [$otherTemplate, $liveStage]))->assertNotFound();

    expect($liveStage->fresh()->name)->toBe('Original');
});
test('a stage cannot be assigned to a parallel group of another template', function () {
    $template = WorkflowTemplate::factory()->create();
    $foreignGroup = WorkflowParallelGroup::factory()->create(['workflow_template_id' => WorkflowTemplate::factory()->create()->id]);
    $role = Role::create(['name' => 'group_role_' . uniqid(), 'guard_name' => 'web']);

    $this->actingAs($this->user)->post(route('workflow-templates.stages.store', $template), [
        'name' => 'Sneaky',
        'display_order' => 1,
        'role_ids' => [$role->id],
        'parallel_group_id' => $foreignGroup->id,
    ])->assertNotFound();

    expect(WorkflowStage::query()->where('name', 'Sneaky')->exists())->toBeFalse();
});

<?php

declare(strict_types=1);

uses(Tests\TenantAppTestCase::class);
use App\Models\Tenant\Branch;
use App\Models\Tenant\WorkflowStage;
use App\Models\Tenant\WorkflowTemplate;
use Inertia\Testing\AssertableInertia as Assert;

test('guest is redirected from index', function () {
    $response = $this->get(route('workflow-templates.index'));

    $response->assertRedirect(route('login'));
});
test('guest is redirected from create', function () {
    $response = $this->get(route('workflow-templates.create'));

    $response->assertRedirect(route('login'));
});
test('user without permission cannot access index', function () {
    $this->role->revokePermissionTo('access workflow templates');

    $response = $this->actingAs($this->user)->get(route('workflow-templates.index'));

    $response->assertForbidden();
});
test('user without create permission cannot access create form', function () {
    $this->role->revokePermissionTo('create workflow template');

    $response = $this->actingAs($this->user)->get(route('workflow-templates.create'));

    $response->assertForbidden();
});
test('user without edit permission cannot access edit form', function () {
    $template = WorkflowTemplate::factory()->create();
    $this->role->revokePermissionTo('edit workflow template');

    $response = $this->actingAs($this->user)->get(route('workflow-templates.edit', $template));

    $response->assertForbidden();
});
test('user without delete permission cannot delete template', function () {
    $template = WorkflowTemplate::factory()->create();
    $this->role->revokePermissionTo('delete workflow template');

    $response = $this->actingAs($this->user)->delete(route('workflow-templates.destroy', $template));

    $response->assertForbidden();
});
test('index returns ok and lists templates', function () {
    WorkflowTemplate::factory()->count(3)->create();

    $response = $this->actingAs($this->user)->get(route('workflow-templates.index'));

    $response->assertOk()->assertInertia(fn(Assert $page) => $page
        ->component('Tenant/WorkflowTemplates/Index')
        ->has('templates', 3)
        ->where('filters', ['query' => null, 'type' => null, 'branchId' => null])
        ->where('can', ['create' => true, 'edit' => true, 'delete' => true]));
});
test('index lists each template with its type branch and stage count', function () {
    $branch = Branch::factory()->create(['name' => 'Kumasi']);
    $template = WorkflowTemplate::factory()->advance()->create(['name' => 'Kumasi Advances', 'branch_id' => $branch->id]);
    WorkflowStage::factory()->count(2)->create(['workflow_template_id' => $template->id]);

    $templates = collect($this->actingAs($this->user)->get(route('workflow-templates.index'))->inertiaProps('templates'));

    expect($templates->firstWhere('id', $template->id))
        ->toMatchArray(['name' => 'Kumasi Advances', 'type' => 'advance', 'branchName' => 'Kumasi', 'stagesCount' => 2]);
});
test('index keeps the chosen branch filter selected', function () {
    $branch = Branch::factory()->create();
    WorkflowTemplate::factory()->create(['branch_id' => $branch->id]);

    $this->actingAs($this->user)
        ->get(route('workflow-templates.index', ['branch_id' => $branch->id, 'type' => 'advance', 'q' => 'Adv']))
        ->assertOk()
        ->assertInertia(fn(Assert $page) => $page
            ->where('filters', ['query' => 'Adv', 'type' => 'advance', 'branchId' => $branch->id]));
});
test('index tells the page which template actions the user may take', function () {
    $this->role->revokePermissionTo(['create workflow template', 'delete workflow template']);

    $this->actingAs($this->user)
        ->get(route('workflow-templates.index'))
        ->assertOk()
        ->assertInertia(fn(Assert $page) => $page->where('can', ['create' => false, 'edit' => true, 'delete' => false]));
});
test('create form returns ok', function () {
    $response = $this->actingAs($this->user)->get(route('workflow-templates.create'));

    $response->assertOk();
});
test('create form passes branches to view', function () {
    Branch::factory()->count(3)->create();

    $response = $this->actingAs($this->user)->get(route('workflow-templates.create'));

    $response->assertOk()->assertInertia(fn(Assert $page) => $page
        ->component('Tenant/WorkflowTemplates/Create')
        ->has('branches', Branch::count()));
});
test('user can create workflow template', function () {
    $response = $this->actingAs($this->user)->post(route('workflow-templates.store'), [
        'name' => 'Staff Advance Approval',
        'type' => 'advance',
    ]);

    $template = WorkflowTemplate::where('name', 'Staff Advance Approval')->firstOrFail();
    $response->assertRedirect(route('workflow-templates.show', $template));

    $this->assertDatabaseHas('workflow_templates', [
        'name' => 'Staff Advance Approval',
        'type' => 'advance',
    ]);
});
test('store requires name', function () {
    $response = $this->actingAs($this->user)->post(route('workflow-templates.store'), [
        'type' => 'advance',
    ]);

    $response->assertSessionHasErrors('name');
});
test('store requires valid type', function () {
    $response = $this->actingAs($this->user)->post(route('workflow-templates.store'), [
        'name' => 'Test',
        'type' => 'invalid_type',
    ]);

    $response->assertSessionHasErrors('type');
});
test('store rejects missing type', function () {
    $response = $this->actingAs($this->user)->post(route('workflow-templates.store'), [
        'name' => 'Test',
    ]);

    $response->assertSessionHasErrors('type');
});
test('store accepts all valid types', function () {
    foreach ([App\Enums\Tenant\PaymentRequestType::Advance->value, App\Enums\Tenant\PaymentRequestType::Retirement->value] as $type) {
        $response = $this->actingAs($this->user)->post(route('workflow-templates.store'), [
            'name' => "Template {$type}",
            'type' => $type,
        ]);

        $response->assertSessionHasNoErrors();
    }

    // store no longer accepts 'expense' templates, so two templates are created here
    $this->assertDatabaseCount('workflow_templates', 2);
});
test('user can create branch specific template', function () {
    $branch = Branch::factory()->create();

    $response = $this->actingAs($this->user)->post(route('workflow-templates.store'), [
        'name' => 'Branch Advance Approval',
        'type' => 'advance',
        'branch_id' => $branch->id,
    ]);

    $template = WorkflowTemplate::where('name', 'Branch Advance Approval')->firstOrFail();
    $response->assertRedirect(route('workflow-templates.show', $template));
    $this->assertDatabaseHas('workflow_templates', [
        'name' => 'Branch Advance Approval',
        'type' => 'advance',
        'branch_id' => $branch->id,
    ]);
});
test('store rejects nonexistent branch id', function () {
    $response = $this->actingAs($this->user)->post(route('workflow-templates.store'), [
        'name' => 'Test Template',
        'type' => 'advance',
        'branch_id' => 999999,
    ]);

    $response->assertSessionHasErrors('branch_id');
});
test('store without branch id creates master template', function () {
    $response = $this->actingAs($this->user)->post(route('workflow-templates.store'), [
        'name' => 'Master Advance Approval',
        'type' => 'advance',
    ]);

    $response->assertSessionHasNoErrors();
    $this->assertDatabaseHas('workflow_templates', [
        'name' => 'Master Advance Approval',
        'branch_id' => null,
    ]);
});
test('show returns ok with template data', function () {
    $template = WorkflowTemplate::factory()->create();

    $response = $this->actingAs($this->user)->get(route('workflow-templates.show', $template));

    $response->assertOk()->assertInertia(fn(Assert $page) => $page
        ->component('Tenant/WorkflowTemplates/Show')
        ->where('template.id', $template->id)
        ->where('template.name', $template->name)
        ->where('template.isDraft', false)
        ->where('template.isCurrent', true));
});
test('show lists the stages in display order with their roles groups and scope', function () {
    $template = WorkflowTemplate::factory()->create();
    $group = App\Models\Tenant\WorkflowParallelGroup::create(['workflow_template_id' => $template->id, 'name' => 'Finance & HR', 'require_all' => true]);
    $later = WorkflowStage::factory()->create([
        'workflow_template_id' => $template->id,
        'name' => 'CFO Approval',
        'display_order' => 2,
        'skip_below_amount' => 1500,
        'parallel_group_id' => $group->id,
        'scope_to_branch' => false,
        'scope_to_department' => true,
    ]);
    $later->roles()->attach($this->role->id);
    WorkflowStage::factory()->create(['workflow_template_id' => $template->id, 'name' => 'Line Manager', 'display_order' => 1]);

    $response = $this->actingAs($this->user)->get(route('workflow-templates.show', $template));

    $response->assertOk()->assertInertia(fn(Assert $page) => $page
        ->where('parallelGroups', [['id' => $group->id, 'name' => 'Finance & HR', 'requireAll' => true]])
        ->where('template.stagesCount', 2)
        ->where('stages.0.name', 'Line Manager')
        ->where('stages.1.name', 'CFO Approval')
        ->where('stages.1.roleNames', [$this->role->name])
        ->where('stages.1.parallelGroup.name', 'Finance & HR')
        ->where('stages.1.skipBelowAmount', '1,500.00')
        ->where('stages.1.scopeToBranch', false)
        ->where('stages.1.scopeToDepartment', true));
});
test('show hides the stage and group controls from users who cannot edit the template', function () {
    $template = WorkflowTemplate::factory()->create();
    $this->role->revokePermissionTo('edit workflow template');

    $this->actingAs($this->user)
        ->get(route('workflow-templates.show', $template))
        ->assertOk()
        ->assertInertia(fn(Assert $page) => $page->where('can.edit', false));
});
test('the stage column help tooltips have their text in every language', function () {
    foreach (['en', 'fr'] as $locale) {
        foreach (['order', 'stage_name', 'roles', 'parallel_group', 'skip_below', 'approver_scope'] as $column) {
            $key = "workflows.show.column_tips.{$column}";

            expect(__($key, [], $locale))->not->toBe($key);
        }
    }
});
test('edit form returns ok with template', function () {
    $template = WorkflowTemplate::factory()->create();

    $response = $this->actingAs($this->user)->get(route('workflow-templates.edit', $template));

    $response->assertOk()->assertInertia(fn(Assert $page) => $page
        ->component('Tenant/WorkflowTemplates/Edit')
        ->where('template.id', $template->id)
        ->where('template.name', $template->name)
        ->where('can.delete', true));
});
test('edit form does not pass branches to view', function () {
    $template = WorkflowTemplate::factory()->create();
    Branch::factory()->count(2)->create();

    $response = $this->actingAs($this->user)->get(route('workflow-templates.edit', $template));

    $response->assertOk()->assertInertia(fn(Assert $page) => $page->missing('branches'));
});
test('user can update template name only', function () {
    $template = WorkflowTemplate::factory()->advance()->create(['name' => 'Old Name']);

    $response = $this->actingAs($this->user)->put(route('workflow-templates.update', $template), [
        'name' => 'New Name',
    ]);

    $response->assertRedirect(route('workflow-templates.show', $template));
    $this->assertDatabaseHas('workflow_templates', ['id' => $template->id, 'name' => 'New Name']);
});
test('update ignores submitted type and branch id', function () {
    $branch = Branch::factory()->create();
    $template = WorkflowTemplate::factory()->advance()->create(['branch_id' => null]);

    $response = $this->actingAs($this->user)->put(route('workflow-templates.update', $template), [
        'name' => 'New Name',
        'type' => App\Enums\Tenant\PaymentRequestType::Retirement->value,
        'branch_id' => $branch->id,
    ]);

    $response->assertRedirect(route('workflow-templates.show', $template));
    $this->assertDatabaseHas('workflow_templates', [
        'id' => $template->id,
        'name' => 'New Name',
        'type' => 'advance',
        'branch_id' => null,
    ]);
});
test('name update is allowed even when template has active instances', function () {
    $template = WorkflowTemplate::factory()->create(['type' => 'advance']);
    App\Models\Tenant\WorkflowInstance::create([
        'workflow_template_id' => $template->id,
        'workflowable_type' => App\Models\Tenant\PaymentRequest::class,
        'workflowable_id' => App\Models\Tenant\PaymentRequest::factory()->advance()->create(['status' => 'in_workflow'])->id,
        'status' => 'in_progress',
    ]);

    $response = $this->actingAs($this->user)->put(route('workflow-templates.update', $template), [
        'name' => 'Changed Name',
    ]);

    $response->assertRedirect(route('workflow-templates.show', $template));
    $response->assertSessionHasNoErrors();
    $this->assertDatabaseHas('workflow_templates', ['id' => $template->id, 'name' => 'Changed Name']);
});
test('name update does not create new version', function () {
    $template = WorkflowTemplate::factory()->create(['type' => 'advance']);
    App\Models\Tenant\WorkflowInstance::create([
        'workflow_template_id' => $template->id,
        'workflowable_type' => App\Models\Tenant\PaymentRequest::class,
        'workflowable_id' => App\Models\Tenant\PaymentRequest::factory()->advance()->create(['status' => 'in_workflow'])->id,
        'status' => 'in_progress',
    ]);

    $this->actingAs($this->user)->put(route('workflow-templates.update', $template), [
        'name' => 'Changed Name',
    ]);

    $this->assertDatabaseCount('workflow_templates', 1);
    $template->refresh();
    expect($template->version)->toBe(1);
    expect($template->is_current)->toBeTrue();
});
test('user can delete workflow template', function () {
    $template = WorkflowTemplate::factory()->create();

    $response = $this->actingAs($this->user)->delete(route('workflow-templates.destroy', $template));

    $response->assertRedirect(route('workflow-templates.index'));
    $this->assertDatabaseMissing('workflow_templates', ['id' => $template->id]);
});
test('destroy is blocked when template has active instances', function () {
    $template = WorkflowTemplate::factory()->create(['type' => 'advance']);
    App\Models\Tenant\WorkflowInstance::create([
        'workflow_template_id' => $template->id,
        'workflowable_type' => App\Models\Tenant\PaymentRequest::class,
        'workflowable_id' => App\Models\Tenant\PaymentRequest::factory()->advance()->create(['status' => 'in_workflow'])->id,
        'status' => 'in_progress',
    ]);

    $response = $this->actingAs($this->user)->delete(route('workflow-templates.destroy', $template));

    $response->assertRedirect()->assertSessionHas('error');
    $this->assertDatabaseHas('workflow_templates', ['id' => $template->id]);
});
test('destroy is blocked when any version in family has active instances', function () {
    $superseded = WorkflowTemplate::factory()->create(['type' => 'advance', 'version' => 1, 'is_current' => false]);
    $current = WorkflowTemplate::factory()->create([
        'type' => 'advance',
        'template_group_id' => $superseded->template_group_id,
        'version' => 2,
        'is_current' => true,
    ]);
    App\Models\Tenant\WorkflowInstance::create([
        'workflow_template_id' => $superseded->id,
        'workflowable_type' => App\Models\Tenant\PaymentRequest::class,
        'workflowable_id' => App\Models\Tenant\PaymentRequest::factory()->advance()->create(['status' => 'in_workflow'])->id,
        'status' => 'in_progress',
    ]);

    $response = $this->actingAs($this->user)->delete(route('workflow-templates.destroy', $current));

    $response->assertRedirect()->assertSessionHas('error');
    $this->assertDatabaseHas('workflow_templates', ['id' => $current->id]);
    $this->assertDatabaseHas('workflow_templates', ['id' => $superseded->id]);
});
test('destroy deletes all versions in family when none have active instances', function () {
    $superseded = WorkflowTemplate::factory()->create(['type' => 'advance', 'version' => 1, 'is_current' => false]);
    $current = WorkflowTemplate::factory()->create([
        'type' => 'advance',
        'template_group_id' => $superseded->template_group_id,
        'version' => 2,
        'is_current' => true,
    ]);

    $response = $this->actingAs($this->user)->delete(route('workflow-templates.destroy', $current));

    $response->assertRedirect(route('workflow-templates.index'));
    $this->assertDatabaseMissing('workflow_templates', ['id' => $current->id]);
    $this->assertDatabaseMissing('workflow_templates', ['id' => $superseded->id]);
});
test('destroy blocked with friendly message when version has only terminal instances', function () {
    $template = WorkflowTemplate::factory()->create(['type' => 'advance']);
    App\Models\Tenant\WorkflowInstance::create([
        'workflow_template_id' => $template->id,
        'workflowable_type' => App\Models\Tenant\PaymentRequest::class,
        'workflowable_id' => App\Models\Tenant\PaymentRequest::factory()->advance()->create(['status' => 'approved'])->id,
        'status' => 'completed',
    ]);

    $response = $this->actingAs($this->user)->delete(route('workflow-templates.destroy', $template));

    $response->assertRedirect(route('workflow-templates.show', $template));
    $response->assertSessionHas('error', __('flash.workflows.template_has_history'));
    $this->assertDatabaseHas('workflow_templates', ['id' => $template->id]);
});
test('guest is redirected from versions', function () {
    $template = WorkflowTemplate::factory()->create();

    $response = $this->get(route('workflow-templates.versions', $template));

    $response->assertRedirect(route('login'));
});
test('user without permission cannot access versions', function () {
    $template = WorkflowTemplate::factory()->create();
    $this->role->revokePermissionTo('access workflow templates');

    $response = $this->actingAs($this->user)->get(route('workflow-templates.versions', $template));

    $response->assertForbidden();
});
test('versions returns ok and lists all versions in family', function () {
    $superseded = WorkflowTemplate::factory()->create(['version' => 1, 'is_current' => false]);
    $current = WorkflowTemplate::factory()->create([
        'template_group_id' => $superseded->template_group_id,
        'version' => 2,
        'is_current' => true,
    ]);

    $response = $this->actingAs($this->user)->get(route('workflow-templates.versions', $current));

    $response->assertOk()->assertInertia(fn(Assert $page) => $page
        ->component('Tenant/WorkflowTemplates/Versions')
        ->where('template.id', $current->id)
        ->has('versions', 2)
        ->where('versions.0.version', 2)
        ->where('versions.1.version', 1));
});
test('versions shows correct current flag per row', function () {
    $superseded = WorkflowTemplate::factory()->create(['version' => 1, 'is_current' => false]);
    $current = WorkflowTemplate::factory()->create([
        'template_group_id' => $superseded->template_group_id,
        'version' => 2,
        'is_current' => true,
    ]);

    $response = $this->actingAs($this->user)->get(route('workflow-templates.versions', $current));

    $versions = collect($response->inertiaProps('versions'))->keyBy('id');
    expect($versions[$superseded->id]['isCurrent'])->toBeFalse();
    expect($versions[$current->id]['isCurrent'])->toBeTrue();
});
test('user can publish a draft', function () {
    $current = WorkflowTemplate::factory()->create(['version' => 1, 'is_current' => true]);
    $draft = WorkflowTemplate::factory()->draft()->create([
        'template_group_id' => $current->template_group_id,
        'version' => 2,
    ]);

    $response = $this->actingAs($this->user)->post(route('workflow-templates.publish', $draft));

    $response->assertRedirect(route('workflow-templates.show', $draft));
    $response->assertSessionHas('success');
    $draft->refresh();
    expect($draft->is_current)->toBeTrue();
    expect($draft->status)->toBe('published');
    expect($current->fresh()->is_current)->toBeFalse();
});
test('publish rejects a non draft template', function () {
    $template = WorkflowTemplate::factory()->create();

    $response = $this->actingAs($this->user)->post(route('workflow-templates.publish', $template));

    $response->assertStatus(422);
    expect($template->fresh()->is_current)->toBeTrue();
});
test('user without edit permission cannot publish', function () {
    $draft = WorkflowTemplate::factory()->draft()->create();
    $this->role->revokePermissionTo('edit workflow template');

    $response = $this->actingAs($this->user)->post(route('workflow-templates.publish', $draft));

    $response->assertForbidden();
});
test('user can discard a draft', function () {
    $current = WorkflowTemplate::factory()->create(['version' => 1, 'is_current' => true]);
    $draft = WorkflowTemplate::factory()->draft()->create([
        'template_group_id' => $current->template_group_id,
        'version' => 2,
    ]);

    $response = $this->actingAs($this->user)->delete(route('workflow-templates.draft.discard', $draft));

    $response->assertRedirect(route('workflow-templates.show', $current));
    $response->assertSessionHas('success');
    $this->assertDatabaseMissing('workflow_templates', ['id' => $draft->id]);
});
test('discard rejects a non draft template', function () {
    $template = WorkflowTemplate::factory()->create();

    $response = $this->actingAs($this->user)->delete(route('workflow-templates.draft.discard', $template));

    $response->assertStatus(422);
    $this->assertDatabaseHas('workflow_templates', ['id' => $template->id]);
});
test('user without edit permission cannot discard draft', function () {
    $draft = WorkflowTemplate::factory()->draft()->create();
    $this->role->revokePermissionTo('edit workflow template');

    $response = $this->actingAs($this->user)->delete(route('workflow-templates.draft.discard', $draft));

    $response->assertForbidden();
});
test('versions shows instance counts per version', function () {
    $template = WorkflowTemplate::factory()->create(['type' => 'advance']);
    App\Models\Tenant\WorkflowInstance::create([
        'workflow_template_id' => $template->id,
        'workflowable_type' => App\Models\Tenant\PaymentRequest::class,
        'workflowable_id' => App\Models\Tenant\PaymentRequest::factory()->advance()->create(['status' => 'in_workflow'])->id,
        'status' => 'in_progress',
    ]);

    $response = $this->actingAs($this->user)->get(route('workflow-templates.versions', $template));

    $versions = collect($response->inertiaProps('versions'))->keyBy('id');
    expect($versions[$template->id]['instancesCount'])->toBe(1);
    expect($versions[$template->id]['activeInstancesCount'])->toBe(1);
});

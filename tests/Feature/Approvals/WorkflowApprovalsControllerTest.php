<?php

declare(strict_types=1);

uses(Tests\TenantAppTestCase::class);
use App\Models\Role;
use App\Models\Tenant\Branch;
use App\Models\Tenant\Department;
use App\Models\Tenant\PaymentRequest;
use App\Models\Tenant\Staff;
use App\Models\Tenant\User;
use App\Models\Tenant\WorkflowInstance;
use App\Models\Tenant\WorkflowInstanceStage;
use App\Models\Tenant\WorkflowStage;
use App\Models\Tenant\WorkflowTemplate;
use App\Services\PaymentRequestService;
use App\Services\WorkflowTemplateVersioningService;
use Inertia\Testing\AssertableInertia as Assert;

function submitRequestWithTemplate(): array
{
    $template = WorkflowTemplate::factory()->advance()->create();
    $stage = WorkflowStage::factory()->create([
        'workflow_template_id' => $template->id,
        'display_order' => 1,
    ]);
    $stage->roles()->attach(test()->role->id);

    $paymentRequest = PaymentRequest::factory()->advance()->create([
        'branch_id' => test()->branch->id,
        'status' => 'draft',
    ]);

    app(PaymentRequestService::class)->submit($paymentRequest);

    $instanceStage = WorkflowInstanceStage::where('status', 'active')->latest()->first();

    return [$paymentRequest, $instanceStage];
}
test('guest is redirected from index', function () {
    $response = $this->get(route('approvals.index'));

    $response->assertRedirect(route('login'));
});
test('guest is redirected from show', function () {
    [, $instanceStage] = submitRequestWithTemplate();

    $response = $this->get(route('approvals.show', $instanceStage));

    $response->assertRedirect(route('login'));
});
test('user without permission cannot access index', function () {
    $this->role->revokePermissionTo('approve requests');

    $response = $this->actingAs($this->user)->get(route('approvals.index'));

    $response->assertForbidden();
});
test('user whose role is not on stage cannot view review screen', function () {
    [, $instanceStage] = submitRequestWithTemplate();

    // Detach this role from the stage so canUserActOnStage returns false
    $instanceStage->stage->roles()->detach($this->role->id);

    $response = $this->actingAs($this->user)->get(route('approvals.show', $instanceStage));

    $response->assertForbidden();
});
test('index shows active stages for user role', function () {
    submitRequestWithTemplate();

    $response = $this->actingAs($this->user)->get(route('approvals.index'));

    $response->assertOk()->assertInertia(fn(Assert $page) => $page
        ->component('Tenant/Approvals/Index')
        ->has('items', 1)
        ->where('pagination.total', 1)
        ->where('referrals', []));
});
test('index lists each waiting request with its staff, amount and stage', function () {
    [$paymentRequest, $instanceStage] = submitRequestWithTemplate();
    $paymentRequest->load(['staff', 'currency']);

    $this->actingAs($this->user)
        ->get(route('approvals.index'))
        ->assertOk()
        ->assertInertia(fn(Assert $page) => $page
            ->where('items.0.instanceStageId', $instanceStage->id)
            ->where('items.0.requestId', $paymentRequest->id)
            ->where('items.0.staffName', $paymentRequest->staff?->full_name)
            ->where('items.0.type', 'advance')
            ->where('items.0.currencySymbol', $paymentRequest->currency->symbol ?? '')
            ->where('items.0.totalAmount', number_format((float) $paymentRequest->total_amount, 2))
            ->where('items.0.stageName', $instanceStage->stage->name));
});
test('index and review screen show a retirement at the amount it spent', function () {
    $template = WorkflowTemplate::factory()->create(['type' => 'retirement']);
    $stage = WorkflowStage::factory()->create(['workflow_template_id' => $template->id, 'display_order' => 1]);
    $stage->roles()->attach($this->role->id);
    $advance = PaymentRequest::factory()->advance()->create(['branch_id' => $this->branch->id, 'status' => 'disbursed', 'total_amount' => 900]);
    $retirement = App\Models\Tenant\RetirementRequest::factory()->create([
        'payment_request_id' => $advance->id,
        'status' => 'in_workflow',
        'total_amount_expended' => 640.5,
    ]);
    $instance = WorkflowInstance::create([
        'workflow_template_id' => $template->id,
        'workflowable_type' => App\Models\Tenant\RetirementRequest::class,
        'workflowable_id' => $retirement->id,
        'status' => 'in_progress',
        'branch_id' => $this->branch->id,
    ]);
    $instanceStage = WorkflowInstanceStage::create([
        'workflow_instance_id' => $instance->id,
        'workflow_stage_id' => $stage->id,
        'status' => 'active',
        'approver_pool' => 'primary',
        'started_at' => now(),
    ]);

    $this->actingAs($this->user)
        ->get(route('approvals.index'))
        ->assertOk()
        ->assertInertia(fn(Assert $page) => $page
            ->where('items.0.type', 'retirement')
            ->where('items.0.totalAmount', '640.50'));

    $this->actingAs($this->user)
        ->get(route('approvals.show', $instanceStage))
        ->assertOk()
        ->assertInertia(fn(Assert $page) => $page
            ->where('request.totalAmount', '640.50')
            ->where('request.retiredRequest.id', $advance->id)
            ->where('request.retiredRequest.totalAmount', '900.00')
            ->where('request.url', route('retirement-requests.show', $retirement)));
});
test('index shows empty state when nothing pending', function () {
    $response = $this->actingAs($this->user)->get(route('approvals.index'));

    $response->assertOk()->assertInertia(fn(Assert $page) => $page
        ->component('Tenant/Approvals/Index')
        ->where('items', [])
        ->where('pagination.total', 0));
});
test('index excludes branch scoped stage when user branch does not match', function () {
    $template = WorkflowTemplate::factory()->advance()->create();
    $stage = WorkflowStage::factory()->create([
        'workflow_template_id' => $template->id,
        'display_order' => 1,
        'scope_to_branch' => true,
    ]);
    $stage->roles()->attach($this->role->id);

    $otherBranch = Branch::factory()->create();
    $paymentRequest = PaymentRequest::factory()->advance()->create([
        'status' => 'draft',
        'branch_id' => $otherBranch->id,
    ]);
    app(PaymentRequestService::class)->submit($paymentRequest);

    // User's staff branch differs from the request's branch
    Staff::factory()->withUser($this->user)->withBranch($this->branch)->create();

    $response = $this->actingAs($this->user)->get(route('approvals.index'));

    $response->assertOk();
    expect($response->inertiaProps('items'))->toHaveCount(0);
});
test('index includes branch scoped stage when user branch matches', function () {
    $template = WorkflowTemplate::factory()->advance()->create();
    $stage = WorkflowStage::factory()->create([
        'workflow_template_id' => $template->id,
        'display_order' => 1,
        'scope_to_branch' => true,
    ]);
    $stage->roles()->attach($this->role->id);

    $paymentRequest = PaymentRequest::factory()->advance()->create([
        'status' => 'draft',
        'branch_id' => $this->branch->id,
    ]);

    // User's staff branch matches the request's branch
    Staff::factory()->withUser($this->user)->withBranch($this->branch)->create();
    app(PaymentRequestService::class)->submit($paymentRequest);

    $response = $this->actingAs($this->user)->get(route('approvals.index'));

    $response->assertOk();
    expect($response->inertiaProps('items'))->toHaveCount(1);
});
test('index excludes department scoped stage when user department does not match', function () {
    $template = WorkflowTemplate::factory()->advance()->create();
    $stage = WorkflowStage::factory()->create([
        'workflow_template_id' => $template->id,
        'display_order' => 1,
        'scope_to_department' => true,
    ]);
    $stage->roles()->attach($this->role->id);

    /** @var User $submitter */
    $submitter = User::factory()->create([
        'branch_id' => $this->branch->id,
        'operational_branch_id' => $this->branch->id,
    ]);
    $submitterDept = Department::factory()->create();
    Staff::factory()->withUser($submitter)->create(['department_id' => $submitterDept->id]);

    $paymentRequest = PaymentRequest::factory()->advance()->create(['status' => 'draft']);
    app(PaymentRequestService::class)->submit($paymentRequest, $submitter);

    // User's department differs from the submitter's department
    $otherDept = Department::factory()->create();
    Staff::factory()->withUser($this->user)->create(['department_id' => $otherDept->id]);

    $response = $this->actingAs($this->user)->get(route('approvals.index'));

    $response->assertOk();
    expect($response->inertiaProps('items'))->toHaveCount(0);
});
test('index includes department scoped stage when user department matches', function () {
    $template = WorkflowTemplate::factory()->advance()->create();
    $stage = WorkflowStage::factory()->create([
        'workflow_template_id' => $template->id,
        'display_order' => 1,
        'scope_to_department' => true,
    ]);
    $stage->roles()->attach($this->role->id);

    /** @var User $submitter */
    $submitter = User::factory()->create([
        'branch_id' => $this->branch->id,
        'operational_branch_id' => $this->branch->id,
    ]);
    $dept = Department::factory()->create();
    Staff::factory()->withUser($submitter)->create(['department_id' => $dept->id]);

    $paymentRequest = PaymentRequest::factory()->advance()->create(['status' => 'draft']);

    // User's department matches the submitter's department
    Staff::factory()->withUser($this->user)->create(['department_id' => $dept->id]);
    app(PaymentRequestService::class)->submit($paymentRequest, $submitter);

    $response = $this->actingAs($this->user)->get(route('approvals.index'));

    $response->assertOk();
    expect($response->inertiaProps('items'))->toHaveCount(1);
});
test('index excludes branch scoped stage for user without staff profile', function () {
    $template = WorkflowTemplate::factory()->advance()->create();
    $stage = WorkflowStage::factory()->create([
        'workflow_template_id' => $template->id,
        'display_order' => 1,
        'scope_to_branch' => true,
    ]);
    $stage->roles()->attach($this->role->id);

    $paymentRequest = PaymentRequest::factory()->advance()->create([
        'status' => 'draft',
        'branch_id' => $this->branch->id,
    ]);
    app(PaymentRequestService::class)->submit($paymentRequest);

    // A missing staff profile fails closed for scoped approvals.
    $response = $this->actingAs($this->user)->get(route('approvals.index'));

    $response->assertOk();
    expect($response->inertiaProps('items'))->toHaveCount(0);
});
test('index excludes department scoped stage for user without staff profile', function () {
    $template = WorkflowTemplate::factory()->advance()->create();
    $stage = WorkflowStage::factory()->create([
        'workflow_template_id' => $template->id,
        'display_order' => 1,
        'scope_to_department' => true,
    ]);
    $stage->roles()->attach($this->role->id);

    /** @var User $submitter */
    $submitter = User::factory()->create([
        'branch_id' => $this->branch->id,
        'operational_branch_id' => $this->branch->id,
    ]);
    $dept = Department::factory()->create();
    Staff::factory()->withUser($submitter)->create(['department_id' => $dept->id]);

    $paymentRequest = PaymentRequest::factory()->advance()->create(['status' => 'draft']);
    app(PaymentRequestService::class)->submit($paymentRequest, $submitter);

    // A missing staff profile fails closed for scoped approvals.
    $response = $this->actingAs($this->user)->get(route('approvals.index'));

    $response->assertOk();
    expect($response->inertiaProps('items'))->toHaveCount(0);
});
test('workflow administrator can retry a blocked stage after adding a fallback approver', function () {
    $template = WorkflowTemplate::factory()->advance()->create();
    $fallbackRole = Role::create(['name' => 'web_fallback_' . uniqid(), 'guard_name' => 'web']);
    $stage = WorkflowStage::factory()->create([
        'workflow_template_id' => $template->id,
        'display_order' => 1,
    ]);
    $stage->roles()->attach($this->role->id);
    $stage->fallbackRoles()->attach($fallbackRole->id);
    $paymentRequest = PaymentRequest::factory()->advance()->create(['status' => 'draft']);
    app(PaymentRequestService::class)->submit($paymentRequest, $this->user);
    $instanceStage = WorkflowInstanceStage::latest()->firstOrFail();
    User::factory()->create()->assignRole($fallbackRole);

    $response = $this->actingAs($this->user)->post(route('approvals.retry', $instanceStage));

    $response->assertRedirect();
    $response->assertSessionHas('success');
    expect($instanceStage->fresh()->status)->toBe('active')
        ->and($instanceStage->fresh()->approver_pool)->toBe('fallback');
});
test('workflow administrator can recover a pinned stage and prepare the main workflow repair', function () {
    $template = WorkflowTemplate::factory()->advance()->create();
    $stage = WorkflowStage::factory()->create([
        'workflow_template_id' => $template->id,
        'display_order' => 1,
    ]);
    $stage->roles()->attach($this->role->id);
    $paymentRequest = PaymentRequest::factory()->advance()->create([
        'branch_id' => $this->branch->id,
        'status' => 'draft',
    ]);
    app(PaymentRequestService::class)->submit($paymentRequest, $this->user);
    $instanceStage = WorkflowInstanceStage::latest()->firstOrFail();
    $recoveryRole = Role::create(['name' => 'recovery_' . uniqid(), 'guard_name' => 'web']);
    $eligibleApprover = User::factory()->create([
        'first_name' => 'Eligible',
        'last_name' => 'Approver',
        'email' => 'eligible.approver@example.test',
    ]);
    $eligibleApprover->assignRole($recoveryRole);

    $fork = app(WorkflowTemplateVersioningService::class)->forkDraft($template);
    $draftStage = WorkflowStage::findOrFail($fork->stageIdMap[$stage->id]);
    $draftStage->fallbackRoles()->attach($recoveryRole->id);

    expect(app(App\Services\WorkflowEngineService::class)->retryBlockedStage($instanceStage))->toBeFalse();

    $this->actingAs($this->user)
        ->post(route('approvals.recovery.store', $instanceStage), [
            'role_id' => $recoveryRole->id,
            'reason' => 'The original workflow version has no independent fallback.',
        ])
        ->assertRedirect(route('payment-requests.show', $paymentRequest))
        ->assertSessionHas('success');

    expect($instanceStage->fresh()->status)->toBe('active')
        ->and($instanceStage->fresh()->approver_pool)->toBe('fallback')
        ->and($instanceStage->fresh()->instance->workflow_template_id)->toBe($template->id);
    $this->assertDatabaseHas('workflow_instance_stage_recovery_roles', [
        'workflow_instance_stage_id' => $instanceStage->id,
        'role_id' => $recoveryRole->id,
        'applied_by_user_id' => $this->user->id,
    ]);

    $this->actingAs($this->user)
        ->get(route('payment-requests.show', $paymentRequest))
        ->assertOk()
        ->assertInertia(fn(Assert $page) => $page
            ->component('Tenant/PaymentRequests/Show')
            ->where('stages.0.id', $instanceStage->id)
            ->where('stages.0.templateRepairRoles', [['id' => $recoveryRole->id, 'name' => $recoveryRole->name]])
            ->where('stages.0.recoveryRoleNames', [$recoveryRole->name])
            ->where('stages.0.eligibility.isFallback', true)
            ->where('stages.0.eligibility.eligibleCount', 1)
            ->where('stages.0.eligibility.canCurrentUserAct', false)
            ->where('can.workflowStages.editWorkflowTemplate', true))
        ->assertDontSee($eligibleApprover->email);

    $this->actingAs($this->user)
        ->get(route('approvals.eligible-approvers', [$instanceStage, 'q' => 'Eligible']))
        ->assertOk()
        ->assertInertia(fn(Assert $page) => $page
            ->component('Tenant/Approvals/EligibleApprovers')
            ->where('instanceStageId', $instanceStage->id)
            ->where('requestUrl', route('payment-requests.show', $paymentRequest))
            ->where('search', 'Eligible')
            ->where('eligibleApproverCount', 1)
            ->where('pagination.total', 1)
            ->where('pagination.perPage', 25)
            ->where('approvers', [['id' => $eligibleApprover->id, 'name' => $eligibleApprover->name, 'email' => $eligibleApprover->email]]));

    $this->actingAs($this->user)
        ->get(route('approvals.eligible-approvers', [$instanceStage, 'q' => 'Nobody']))
        ->assertOk()
        ->assertInertia(fn(Assert $page) => $page
            ->where('search', 'Nobody')
            ->where('approvers', []));

    $this->actingAs($this->user)
        ->post(route('approvals.recovery.template', $instanceStage), ['role_id' => $recoveryRole->id])
        ->assertRedirect(route('workflow-templates.show', $fork->newTemplate))
        ->assertSessionHas('warning');

    expect($draftStage->fresh()->fallbackRoles->contains($recoveryRole))->toBeTrue()
        ->and($instanceStage->fresh()->instance->workflow_template_id)->toBe($template->id);
    $this->assertDatabaseHas('workflow_instance_stage_recovery_roles', [
        'workflow_instance_stage_id' => $instanceStage->id,
        'role_id' => $recoveryRole->id,
        'prepared_workflow_template_id' => $fork->newTemplate->id,
        'template_repair_status' => 'draft',
    ]);
    $this->actingAs($this->user)
        ->get(route('payment-requests.show', $paymentRequest))
        ->assertOk()
        ->assertInertia(fn(Assert $page) => $page
            ->where('stages.0.templateRepairRoles', [])
            ->where('stages.0.draftTemplateId', $fork->newTemplate->id));

    app(WorkflowTemplateVersioningService::class)->publish($fork->newTemplate);

    $this->assertDatabaseHas('workflow_instance_stage_recovery_roles', [
        'workflow_instance_stage_id' => $instanceStage->id,
        'role_id' => $recoveryRole->id,
        'prepared_workflow_template_id' => $fork->newTemplate->id,
        'template_repair_status' => 'published',
    ]);
    $this->actingAs($this->user)
        ->get(route('payment-requests.show', $paymentRequest))
        ->assertOk()
        ->assertInertia(fn(Assert $page) => $page
            ->where('stages.0.recoveryRoleNames', [$recoveryRole->name])
            ->where('stages.0.templateRepairRoles', [])
            ->where('stages.0.draftTemplateId', null));

    $futureRequest = PaymentRequest::factory()->advance()->create([
        'branch_id' => $this->branch->id,
        'status' => 'draft',
    ]);
    app(PaymentRequestService::class)->submit($futureRequest, $this->user);
    $futureInstanceStage = $futureRequest->activeWorkflowInstance()
        ->firstOrFail()
        ->instanceStages()
        ->firstOrFail();

    expect($futureInstanceStage->instance->workflow_template_id)->toBe($fork->newTemplate->id)
        ->and($futureInstanceStage->status)->toBe('active')
        ->and($futureInstanceStage->approver_pool)->toBe('fallback');
});
test('workflow recovery routes require workflow template edit permission', function () {
    $template = WorkflowTemplate::factory()->advance()->create();
    $stage = WorkflowStage::factory()->create(['workflow_template_id' => $template->id]);
    $stage->roles()->attach($this->role->id);
    $paymentRequest = PaymentRequest::factory()->advance()->create(['status' => 'draft']);
    app(PaymentRequestService::class)->submit($paymentRequest, $this->user);
    $instanceStage = WorkflowInstanceStage::latest()->firstOrFail();
    $recoveryRole = Role::create(['name' => 'forbidden_recovery_' . uniqid(), 'guard_name' => 'web']);

    $this->role->revokePermissionTo('edit workflow template');
    $this->user->unsetRelation('roles')->unsetRelation('permissions');

    $this->actingAs($this->user)
        ->get(route('approvals.recovery.create', $instanceStage))
        ->assertForbidden();
    $this->actingAs($this->user)
        ->get(route('approvals.eligible-approvers', $instanceStage))
        ->assertForbidden();
    $this->actingAs($this->user)
        ->post(route('approvals.recovery.store', $instanceStage), [
            'role_id' => $recoveryRole->id,
            'reason' => 'Should not be accepted.',
        ])
        ->assertForbidden();
});
test('eligible approver names cannot be viewed outside the administrators branch scope', function () {
    $otherBranch = Branch::factory()->create();
    $template = WorkflowTemplate::factory()->advance()->create();
    $stage = WorkflowStage::factory()->create([
        'workflow_template_id' => $template->id,
        'display_order' => 1,
    ]);
    $stage->roles()->attach($this->role);
    $paymentRequest = PaymentRequest::factory()->advance()->create([
        'branch_id' => $otherBranch->id,
        'status' => 'in_workflow',
    ]);
    $instance = WorkflowInstance::create([
        'workflow_template_id' => $template->id,
        'workflowable_type' => PaymentRequest::class,
        'workflowable_id' => $paymentRequest->id,
        'status' => 'in_progress',
        'branch_id' => $otherBranch->id,
    ]);
    $instanceStage = WorkflowInstanceStage::create([
        'workflow_instance_id' => $instance->id,
        'workflow_stage_id' => $stage->id,
        'status' => 'active',
        'approver_pool' => 'primary',
        'started_at' => now(),
    ]);

    $this->actingAs($this->user)
        ->get(route('approvals.eligible-approvers', $instanceStage))
        ->assertForbidden();
});
test('review screen renders for eligible approver', function () {
    [, $instanceStage] = submitRequestWithTemplate();

    $response = $this->actingAs($this->user)->get(route('approvals.show', $instanceStage));

    $response->assertOk()->assertInertia(fn(Assert $page) => $page
        ->component('Tenant/Approvals/Show')
        ->where('stage.id', $instanceStage->id)
        ->where('stage.name', $instanceStage->stage->name)
        ->where('documentRequest', null)
        ->has('progress', 1)
        ->where('progress.0.isCurrent', true)
        ->where('progress.0.status', 'active')
        ->where('can.cancelDocumentRequest', true));
});
test('review screen shows workflow version badge', function () {
    [, $instanceStage] = submitRequestWithTemplate();

    $response = $this->actingAs($this->user)->get(route('approvals.show', $instanceStage));

    $response->assertOk()->assertInertia(fn(Assert $page) => $page
        ->where('stage.templateVersion', $instanceStage->instance->template->version));
});
test('review screen shows action form when stage is active', function () {
    [, $instanceStage] = submitRequestWithTemplate();

    $response = $this->actingAs($this->user)->get(route('approvals.show', $instanceStage));

    $response->assertOk()->assertInertia(fn(Assert $page) => $page
        ->where('stage.isActive', true)
        ->where('documentRequest', null));
});
test('review screen hides action form when stage already resolved', function () {
    [, $instanceStage] = submitRequestWithTemplate();
    $instanceStage->update(['status' => 'approved']);

    $response = $this->actingAs($this->user)->get(route('approvals.show', $instanceStage));

    $response->assertOk()->assertInertia(fn(Assert $page) => $page->where('stage.isActive', false));
});
test('review screen hides send back button when the stage disallows it', function () {
    [, $instanceStage] = submitRequestWithTemplate();
    $instanceStage->stage->update(['allow_send_back' => false]);

    $response = $this->actingAs($this->user)->get(route('approvals.show', $instanceStage));

    $response->assertOk()->assertInertia(fn(Assert $page) => $page->where('stage.allowSendBack', false));
});
test('review screen shows send back button when the stage allows it', function () {
    [, $instanceStage] = submitRequestWithTemplate();

    $response = $this->actingAs($this->user)->get(route('approvals.show', $instanceStage));

    $response->assertOk()->assertInertia(fn(Assert $page) => $page->where('stage.allowSendBack', true));
});
test('sending back against a stage that disallows it redirects with an error and makes no change', function () {
    [, $instanceStage] = submitRequestWithTemplate();
    $instanceStage->stage->update(['allow_send_back' => false]);

    $this->actingAs($this->user)->post(route('approvals.store', $instanceStage), [
        'action' => 'send_back',
        'comment' => 'Bypassing the UI.',
    ])->assertRedirect()->assertSessionHas('error');

    expect($instanceStage->fresh()->status)->toEqual('active');
});
test('approve marks stage approved and redirects', function () {
    [$paymentRequest, $instanceStage] = submitRequestWithTemplate();

    $response = $this->actingAs($this->user)->post(route('approvals.store', $instanceStage), [
        'action' => 'approve',
        'comment' => 'Looks good.',
    ]);

    $response->assertRedirect(route('payment-requests.show', $paymentRequest));
    $response->assertSessionHas('success');

    $instanceStage->refresh();
    expect($instanceStage->status)->toBe('approved');
});
test('approve completes workflow when last stage', function () {
    [$paymentRequest, $instanceStage] = submitRequestWithTemplate();

    $this->actingAs($this->user)->post(route('approvals.store', $instanceStage), [
        'action' => 'approve',
    ]);

    $paymentRequest->refresh();
    expect($paymentRequest->status)->toBe('approved');
    expect($paymentRequest->approved_at)->not->toBeNull();
});
test('reject cancels workflow, denies the request and redirects', function () {
    [$paymentRequest, $instanceStage] = submitRequestWithTemplate();

    $response = $this->actingAs($this->user)->post(route('approvals.store', $instanceStage), [
        'action' => 'reject',
        'comment' => 'Not justified.',
    ]);

    $response->assertRedirect(route('payment-requests.show', $paymentRequest));

    $paymentRequest->refresh();
    expect($paymentRequest->status)->toBe('denied');
});
test('reject requires comment', function () {
    [, $instanceStage] = submitRequestWithTemplate();

    $response = $this->actingAs($this->user)->post(route('approvals.store', $instanceStage), [
        'action' => 'reject',
    ]);

    $response->assertSessionHasErrors(['comment']);
});
test('send back sets request to sent back status', function () {
    [$paymentRequest, $instanceStage] = submitRequestWithTemplate();

    $response = $this->actingAs($this->user)->post(route('approvals.store', $instanceStage), [
        'action' => 'send_back',
        'comment' => 'Please revise the amounts.',
    ]);

    $response->assertRedirect(route('payment-requests.show', $paymentRequest));

    $paymentRequest->refresh();
    expect($paymentRequest->status)->toBe('sent_back');

    $instanceStage->refresh();
    expect($instanceStage->status)->toBe('sent_back');
});
test('send back requires comment', function () {
    [, $instanceStage] = submitRequestWithTemplate();

    $response = $this->actingAs($this->user)->post(route('approvals.store', $instanceStage), [
        'action' => 'send_back',
    ]);

    $response->assertSessionHasErrors(['comment']);
});
test('start workflow persists branch and department on instance', function () {
    $dept = Department::factory()->create();
    Staff::factory()->withUser($this->user)->withBranch($this->branch)->create(['department_id' => $dept->id]);

    $paymentRequest = PaymentRequest::factory()->advance()->create([
        'status' => 'draft',
        'branch_id' => $this->branch->id,
    ]);

    $template = WorkflowTemplate::factory()->advance()->create();
    WorkflowStage::factory()->create([
        'workflow_template_id' => $template->id,
        'display_order' => 1,
    ]);

    app(PaymentRequestService::class)->submit($paymentRequest, $this->user);

    $instance = $paymentRequest->workflowInstances()->first();
    expect($instance->branch_id)->toBe($this->branch->id);
    expect($instance->department_id)->toBe($dept->id);
});
test('store requires valid action', function () {
    [, $instanceStage] = submitRequestWithTemplate();

    $response = $this->actingAs($this->user)->post(route('approvals.store', $instanceStage), [
        'action' => 'invalid',
    ]);

    $response->assertSessionHasErrors(['action']);
});
test('user whose role is not on stage cannot act', function () {
    [, $instanceStage] = submitRequestWithTemplate();
    $instanceStage->stage->roles()->detach($this->role->id);

    $response = $this->actingAs($this->user)->post(route('approvals.store', $instanceStage), [
        'action' => 'approve',
    ]);

    $response->assertForbidden();
});
test('recovery form offers only the roles not already on the blocked stage', function () {
    $template = WorkflowTemplate::factory()->advance()->create(['name' => 'Advance Approval']);
    $stage = WorkflowStage::factory()->create([
        'workflow_template_id' => $template->id,
        'name' => 'Line Manager',
        'display_order' => 1,
    ]);
    $stage->roles()->attach($this->role->id);
    $paymentRequest = PaymentRequest::factory()->advance()->create(['branch_id' => $this->branch->id, 'status' => 'draft']);
    app(PaymentRequestService::class)->submit($paymentRequest, $this->user);
    $instanceStage = WorkflowInstanceStage::latest()->firstOrFail();
    expect($instanceStage->status)->toBe('blocked');
    $otherRole = Role::create(['name' => 'recovery_option_' . uniqid(), 'guard_name' => 'web']);

    $this->actingAs($this->user)
        ->get(route('approvals.recovery.create', $instanceStage))
        ->assertOk()
        ->assertInertia(fn(Assert $page) => $page
            ->component('Tenant/Approvals/Recovery')
            ->where('instanceStageId', $instanceStage->id)
            ->where('requestUrl', route('payment-requests.show', $paymentRequest))
            ->where('workflowName', 'Advance Approval')
            ->where('stageName', 'Line Manager')
            ->where('roles', fn($roles) => collect($roles)->pluck('value')->contains((string) $otherRole->id)
                && ! collect($roles)->pluck('value')->contains((string) $this->role->id)));
});

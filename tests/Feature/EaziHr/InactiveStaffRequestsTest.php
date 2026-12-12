<?php

declare(strict_types=1);

uses(Tests\TenantAppTestCase::class);
use App\Enums\Tenant\StaffStatus;
use App\Models\Tenant\PaymentRequest;
use App\Models\Tenant\Staff;
use App\Models\Tenant\WorkflowStage;
use App\Models\Tenant\WorkflowTemplate;

function ownRequestForInactiveStaffTest(StaffStatus $status, string $requestStatus): PaymentRequest
{
    $staff = Staff::factory()->withUser(test()->user)->withBranch(test()->branch)->create(['status' => $status]);
    $template = WorkflowTemplate::factory()->create(['type' => 'advance', 'branch_id' => null]);
    WorkflowStage::factory()->create(['workflow_template_id' => $template->id, 'display_order' => 1]);

    return PaymentRequest::factory()->advance()->create([
        'status' => $requestStatus,
        'branch_id' => test()->branch->id,
        'staff_id' => $staff->id,
    ]);
}

test('staff who are not active cannot edit their requests', function (StaffStatus $status, string $requestStatus) {
    $request = ownRequestForInactiveStaffTest($status, $requestStatus);

    $this->actingAs($this->user)
        ->get(route('payment-requests.edit', $request))
        ->assertRedirect(route('payment-requests.show', $request))
        ->assertSessionHas('error', __('flash.requests.staff_not_active_change'));

    $this->actingAs($this->user)
        ->put(route('payment-requests.update', $request), ['items' => [['description' => 'Changed', 'amount' => '10.00']]])
        ->assertForbidden();

    expect($request->items()->where('description', 'Changed')->exists())->toBeFalse();
})->with([
    'suspended, draft' => [StaffStatus::Suspended, 'draft'],
    'terminated, sent back' => [StaffStatus::Terminated, 'sent_back'],
]);
test('staff who are not active cannot submit a draft', function (StaffStatus $status) {
    $request = ownRequestForInactiveStaffTest($status, 'draft');

    $this->actingAs($this->user)
        ->post(route('payment-requests.submit', $request))
        ->assertRedirect(route('payment-requests.show', $request))
        ->assertSessionHas('error', __('flash.requests.staff_not_active_change'));

    expect($request->fresh()->status)->toBe('draft');
})->with([
    'suspended' => [StaffStatus::Suspended],
    'terminated' => [StaffStatus::Terminated],
]);
test('staff who are not active cannot resubmit a request sent back', function (StaffStatus $status) {
    $request = ownRequestForInactiveStaffTest($status, 'sent_back');

    $this->actingAs($this->user)
        ->post(route('payment-requests.resubmit', $request))
        ->assertRedirect(route('payment-requests.show', $request))
        ->assertSessionHas('error', __('flash.requests.staff_not_active_change'));

    expect($request->fresh()->status)->toBe('sent_back');
})->with([
    'suspended' => [StaffStatus::Suspended],
    'terminated' => [StaffStatus::Terminated],
]);
test('active staff still submit their drafts', function () {
    $request = ownRequestForInactiveStaffTest(StaffStatus::Active, 'draft');

    $this->actingAs($this->user)->post(route('payment-requests.submit', $request))->assertSessionHas('success');

    expect($request->fresh()->status)->toBe('in_workflow');
});

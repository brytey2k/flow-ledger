<?php

declare(strict_types=1);

uses(Tests\ApiTenantTestCase::class);
use App\Enums\Tenant\StaffStatus;
use App\Models\Tenant\Currency;
use App\Models\Tenant\PaymentRequest;
use App\Models\Tenant\Staff;
use App\Models\Tenant\WorkflowStage;
use App\Models\Tenant\WorkflowTemplate;

function ownRequestForInactiveStaffApiTest(StaffStatus $status, string $requestStatus): PaymentRequest
{
    $staff = Staff::query()->where('user_id', test()->user->id)->first()
        ?? Staff::factory()->create(['user_id' => test()->user->id, 'branch_id' => test()->branch->id, 'status' => $status]);
    $template = WorkflowTemplate::factory()->create(['type' => 'advance', 'branch_id' => null]);
    WorkflowStage::factory()->create(['workflow_template_id' => $template->id, 'display_order' => 1]);

    return PaymentRequest::factory()->create([
        'staff_id' => $staff->id,
        'branch_id' => test()->branch->id,
        'currency_id' => Currency::factory()->create()->id,
        'type' => 'advance',
        'status' => $requestStatus,
    ]);
}

test('staff who are not active cannot update, submit or resubmit requests through the API', function (StaffStatus $status) {
    $draft = ownRequestForInactiveStaffApiTest($status, 'draft');
    $sentBack = ownRequestForInactiveStaffApiTest($status, 'sent_back');

    $this->putJson("/api/payment-requests/{$draft->id}", ['items' => [['description' => 'Changed', 'amount' => '10.00']]])->assertForbidden();
    $this->postJson("/api/payment-requests/{$draft->id}/submit")->assertForbidden();
    $this->postJson("/api/payment-requests/{$sentBack->id}/resubmit")->assertForbidden();

    expect($draft->fresh()->status)->toBe('draft')
        ->and($sentBack->fresh()->status)->toBe('sent_back')
        ->and($draft->items()->where('description', 'Changed')->exists())->toBeFalse();
})->with([
    'suspended' => [StaffStatus::Suspended],
    'terminated' => [StaffStatus::Terminated],
]);
test('active staff still submit their drafts through the API', function () {
    $draft = ownRequestForInactiveStaffApiTest(StaffStatus::Active, 'draft');

    $this->postJson("/api/payment-requests/{$draft->id}/submit")->assertOk()->assertJsonPath('data.status', 'in_workflow');
});

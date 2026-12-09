<?php

declare(strict_types=1);

uses(Tests\TenantAppTestCase::class);
use App\Enums\Tenant\PaymentMethod;
use App\Enums\Tenant\PermissionKey;
use App\Models\Tenant\Cashbook;
use App\Models\Tenant\PaymentRequest;
use App\Models\Tenant\WorkflowInstance;
use App\Models\Tenant\WorkflowTemplate;
use Inertia\Testing\AssertableInertia as Assert;

test('guest is redirected from index', function () {
    $response = $this->get(route('disbursements.index'));

    $response->assertRedirect(route('login'));
});
test('guest cannot disburse', function () {
    $paymentRequest = PaymentRequest::factory()->advance()->create(['status' => 'approved', 'branch_id' => $this->branch->id]);

    $response = $this->post(route('disbursements.store', $paymentRequest));

    $response->assertRedirect(route('login'));
});
test('user without permission cannot access index', function () {
    $this->role->revokePermissionTo(PermissionKey::DisburseRequests->value);

    $response = $this->actingAs($this->user)->get(route('disbursements.index'));

    $response->assertForbidden();
});
test('user without permission cannot disburse', function () {
    $this->role->revokePermissionTo(PermissionKey::DisburseRequests->value);
    $paymentRequest = PaymentRequest::factory()->advance()->create(['status' => 'approved', 'branch_id' => $this->branch->id]);

    $response = $this->actingAs($this->user)->post(route('disbursements.store', $paymentRequest));

    $response->assertForbidden();
});
test('authorised user sees disbursements index', function () {
    $approved = PaymentRequest::factory()->advance()->create([
        'status' => 'approved',
        'branch_id' => $this->branch->id,
        'total_amount' => 250.00,
    ]);
    Cashbook::create([
        'branch_id' => $this->branch->id,
        'currency_id' => $approved->currency_id,
        'balance' => 1000.00,
    ]);
    PaymentRequest::factory()->advance()->create(['status' => 'draft', 'branch_id' => $this->branch->id]);

    $response = $this->actingAs($this->user)->get(route('disbursements.index'));

    $response->assertOk();
    $response->assertInertia(fn(Assert $page) => $page
        ->component('Tenant/Disbursements/Index')
        ->where('cashPositions', [[
            'branchName' => $this->branch->name,
            'currencySymbol' => $approved->currency->symbol,
            'availableCash' => '750.00',
            'isOvercommitted' => false,
            'currentBalance' => '1,000.00',
            'approvedAwaitingRelease' => '250.00',
        ]])
        ->where('filters', ['query' => null, 'branchId' => null]));
});
test('index only shows approved requests', function () {
    $approved = PaymentRequest::factory()->advance()->create(['status' => 'approved', 'branch_id' => $this->branch->id]);
    PaymentRequest::factory()->advance()->create(['status' => 'draft', 'branch_id' => $this->branch->id]);
    PaymentRequest::factory()->advance()->create(['status' => 'disbursed', 'disbursed_at' => now(), 'branch_id' => $this->branch->id]);

    $response = $this->actingAs($this->user)->get(route('disbursements.index'));

    $response->assertOk();
    $response->assertInertia(fn(Assert $page) => $page
        ->where('requests', fn($requests) => collect($requests)->pluck('id')->all() === [$approved->id])
        ->where('pagination.total', 1));
});
test('index excludes a request submitted by the disbursement user', function () {
    $paymentRequest = PaymentRequest::factory()->advance()->create(['status' => 'approved', 'branch_id' => $this->branch->id]);
    $template = WorkflowTemplate::factory()->advance()->create();
    WorkflowInstance::create([
        'workflow_template_id' => $template->id,
        'workflowable_type' => PaymentRequest::class,
        'workflowable_id' => $paymentRequest->id,
        'submitter_user_id' => $this->user->id,
        'status' => 'completed',
    ]);

    $response = $this->actingAs($this->user)->get(route('disbursements.index'));

    $response->assertOk();
    $response->assertInertia(fn(Assert $page) => $page->where('requests', [])->where('pagination.total', 0));
});
test('authorised user can disburse approved request', function () {
    $paymentRequest = PaymentRequest::factory()->advance()->create(['status' => 'approved', 'branch_id' => $this->branch->id]);
    Cashbook::factory()->funded()->create(['branch_id' => $paymentRequest->branch_id, 'currency_id' => $paymentRequest->currency_id]);

    $response = $this->actingAs($this->user)->post(route('disbursements.store', $paymentRequest), [
        'disbursement_reference' => 'TXN-001',
    ]);

    $response->assertRedirect(route('payment-requests.show', $paymentRequest));
    $response->assertSessionHas('success');

    $this->assertDatabaseHas('payment_requests', [
        'id' => $paymentRequest->id,
        'status' => 'disbursed',
        'disbursement_method' => PaymentMethod::Cash->value,
        'disbursement_reference' => 'TXN-001',
        'disbursed_by_user_id' => $this->user->id,
    ]);
});
test('request submitter cannot disburse the same request', function () {
    $paymentRequest = PaymentRequest::factory()->advance()->create(['status' => 'approved', 'branch_id' => $this->branch->id]);
    $template = WorkflowTemplate::factory()->advance()->create();
    WorkflowInstance::create([
        'workflow_template_id' => $template->id,
        'workflowable_type' => PaymentRequest::class,
        'workflowable_id' => $paymentRequest->id,
        'submitter_user_id' => $this->user->id,
        'status' => 'completed',
    ]);

    $this->actingAs($this->user)->post(route('disbursements.store', $paymentRequest))->assertForbidden();

    expect($paymentRequest->fresh()->status)->toBe('approved');
});
test('disburse without reference is allowed', function () {
    $paymentRequest = PaymentRequest::factory()->advance()->create(['status' => 'approved', 'branch_id' => $this->branch->id]);
    Cashbook::factory()->funded()->create(['branch_id' => $paymentRequest->branch_id, 'currency_id' => $paymentRequest->currency_id]);

    $response = $this->actingAs($this->user)->post(route('disbursements.store', $paymentRequest));

    $response->assertRedirect(route('payment-requests.show', $paymentRequest));
    $this->assertDatabaseHas('payment_requests', [
        'id' => $paymentRequest->id,
        'status' => 'disbursed',
        'disbursement_method' => PaymentMethod::Cash->value,
        'disbursement_reference' => null,
    ]);
});
test('cannot disburse non approved request', function () {
    $paymentRequest = PaymentRequest::factory()->advance()->create(['status' => 'draft', 'branch_id' => $this->branch->id]);

    $response = $this->actingAs($this->user)->post(route('disbursements.store', $paymentRequest));

    $response->assertRedirect(route('payment-requests.show', $paymentRequest));
    $response->assertSessionHas('error');

    $this->assertDatabaseHas('payment_requests', ['id' => $paymentRequest->id, 'status' => 'draft']);
});
test('disbursement method cannot be supplied by the user', function () {
    $paymentRequest = PaymentRequest::factory()->advance()->create(['status' => 'approved', 'branch_id' => $this->branch->id]);

    $response = $this->actingAs($this->user)->post(route('disbursements.store', $paymentRequest), [
        'disbursement_method' => PaymentMethod::BankTransfer->value,
    ]);

    $response->assertSessionHasErrors('disbursement_method');
    $this->assertDatabaseHas('payment_requests', ['id' => $paymentRequest->id, 'status' => 'approved']);
});
test('disburse logs activity', function () {
    $paymentRequest = PaymentRequest::factory()->advance()->create(['status' => 'approved', 'branch_id' => $this->branch->id]);
    Cashbook::factory()->funded()->create(['branch_id' => $paymentRequest->branch_id, 'currency_id' => $paymentRequest->currency_id]);

    $this->actingAs($this->user)->post(route('disbursements.store', $paymentRequest), [
        'disbursement_reference' => 'MM-999',
    ]);

    $this->assertDatabaseHas('activity_log', [
        'subject_type' => PaymentRequest::class,
        'subject_id' => $paymentRequest->id,
        'event' => 'request.disbursed',
    ]);
});
test('cannot disburse when insufficient cashbook balance', function () {
    $paymentRequest = PaymentRequest::factory()->advance()->create([
        'status' => 'approved',
        'branch_id' => $this->branch->id,
        'total_amount' => 100.00,
    ]);

    // Pre-populate cashbook with insufficient balance
    Cashbook::create([
        'branch_id' => $this->branch->id,
        'currency_id' => $paymentRequest->currency_id,
        'balance' => 50.00,
    ]);

    $response = $this->actingAs($this->user)->post(route('disbursements.store', $paymentRequest));

    $response->assertRedirect(route('payment-requests.show', $paymentRequest));
    $response->assertSessionHas('error');

    $this->assertDatabaseHas('payment_requests', ['id' => $paymentRequest->id, 'status' => 'approved']);
});
test('authorised user can disburse approved expense', function () {
    $paymentRequest = PaymentRequest::factory()->expense()->create(['status' => 'approved', 'branch_id' => $this->branch->id]);
    Cashbook::factory()->funded()->create(['branch_id' => $paymentRequest->branch_id, 'currency_id' => $paymentRequest->currency_id]);

    $response = $this->actingAs($this->user)->post(route('disbursements.store', $paymentRequest), [
        'disbursement_reference' => 'TXN-EXP-001',
    ]);

    $response->assertRedirect(route('payment-requests.show', $paymentRequest));
    $response->assertSessionHas('success');

    $this->assertDatabaseHas('payment_requests', [
        'id' => $paymentRequest->id,
        'status' => 'disbursed',
        'disbursement_method' => PaymentMethod::Cash->value,
    ]);
});
test('index sends each request with its total formatted as the list shows it', function () {
    $approved = PaymentRequest::factory()->expense()->create([
        'status' => 'approved',
        'branch_id' => $this->branch->id,
        'total_amount' => 1650.5,
        'approved_at' => '2026-11-27 10:00:00',
    ]);

    $requests = $this->actingAs($this->user)->get(route('disbursements.index'))->inertiaProps('requests');

    expect($requests)->toBe([[
        'id' => $approved->id,
        'staffName' => $approved->staff->full_name,
        'branchName' => $this->branch->name,
        'type' => 'expense',
        'currencySymbol' => $approved->currency->symbol,
        'totalAmount' => '1,650.50',
        'approvedAt' => '2026-11-27T10:00:00+00:00',
    ]]);
});
test('index keeps the branch filter that is set, so the select shows it', function () {
    $response = $this->actingAs($this->user)->get(route('disbursements.index', ['branch_id' => (string) $this->branch->id, 'q' => 'Ama']));

    $response->assertInertia(fn(Assert $page) => $page
        ->where('filters', ['query' => 'Ama', 'branchId' => $this->branch->id])
        ->where('branches', fn($branches) => collect($branches)->contains(['value' => (string) $this->branch->id, 'label' => $this->branch->name])));
});

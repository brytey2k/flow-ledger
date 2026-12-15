<?php

declare(strict_types=1);

uses(Tests\LandlordTestCase::class);
use App\Enums\AuditLogStatus;
use App\Enums\PhoneNumberProblem;
use App\Models\Landlord\AuditLog;
use App\Services\TenantPhoneNumberService;
use Inertia\Testing\AssertableInertia as Assert;

test('only system administrators can open or use the phone numbers page', function () {
    $this->mock(TenantPhoneNumberService::class)->shouldNotReceive('problems', 'apply');

    $this->get(route('landlord.tenants.phone-numbers.index', $this->tenant))->assertRedirect(route('landlord.login'));
    $this->put(route('landlord.tenants.phone-numbers.update', $this->tenant), [
        'fixes' => [['staff_id' => 1, 'current' => '244123456', 'phone' => '+233244123456']],
    ])->assertRedirect(route('landlord.login'));
});

test('the page ticks only the rows whose fix is certain', function () {
    $row = ['name' => 'Ama Mensah', 'branch' => 'Tema'];
    $this->mock(TenantPhoneNumberService::class)->shouldReceive('problems')->once()->andReturn([
        ['staff_id' => 1, ...$row, 'phone' => '+233233244123456', 'problem' => PhoneNumberProblem::RepeatedDialCode, 'suggestion' => '+233244123456'],
        ['staff_id' => 2, ...$row, 'phone' => '244123457', 'problem' => PhoneNumberProblem::NoCountryCode, 'suggestion' => '+233244123457'],
    ]);

    $this->actingAs($this->landlordUser, 'landlord')
        ->get(route('landlord.tenants.phone-numbers.index', $this->tenant))
        ->assertOk()
        ->assertInertia(fn(Assert $page) => $page
            ->component('Landlord/Tenants/PhoneNumbers')
            ->where('tenant.id', $this->tenant->id)
            ->where('problems.0', [
                'staffId' => 1,
                'name' => 'Ama Mensah',
                'branch' => 'Tema',
                'phone' => '+233233244123456',
                'problemLabel' => 'Country code entered twice',
                'suggestion' => '+233244123456',
                'selected' => true,
            ])
            ->where('problems.1.selected', false));
});

test('corrections are audited with the staff ids but not the numbers', function () {
    $this->mock(TenantPhoneNumberService::class)
        ->shouldReceive('apply')->once()
        ->with(Mockery::any(), [
            ['staff_id' => 7, 'current' => '244123456', 'phone' => '+233244123456'],
            ['staff_id' => 8, 'current' => '+23324', 'phone' => null],
        ], $this->landlordUser->email)
        ->andReturn(['numbers_changed' => 1, 'numbers_skipped' => 1]);

    $this->actingAs($this->landlordUser, 'landlord')
        ->put(route('landlord.tenants.phone-numbers.update', $this->tenant), ['fixes' => [
            ['staff_id' => 7, 'current' => '244123456', 'phone' => '+233 24 412 3456'],
            ['staff_id' => 8, 'current' => '+23324', 'phone' => ''],
        ]])
        ->assertRedirect()
        ->assertSessionHas('success', '1 phone number corrected.')
        ->assertSessionHas('error');

    $log = AuditLog::firstOrFail();
    expect($log->action)->toBe('correct-phone-numbers')
        ->and($log->status)->toBe(AuditLogStatus::Completed)
        ->and($log->landlord_user_email)->toBe($this->landlordUser->email)
        ->and($log->filters)->toBe(['staff_ids' => [7, 8]])
        ->and($log->result)->toEqual(['numbers_changed' => 1, 'numbers_skipped' => 1])
        ->and(json_encode($log->getAttributes()))->not->toContain('244123456');
});

test('corrections are validated', function (array $data, string $error) {
    $this->mock(TenantPhoneNumberService::class)->shouldNotReceive('apply');

    $this->actingAs($this->landlordUser, 'landlord')
        ->put(route('landlord.tenants.phone-numbers.update', $this->tenant), $data)
        ->assertSessionHasErrors($error);
})->with([
    'nothing ticked' => [['fixes' => []], 'fixes'],
    'incomplete number' => [['fixes' => [['staff_id' => 1, 'current' => '24412', 'phone' => '+23324412']]], 'fixes.0.phone'],
    'no country code' => [['fixes' => [['staff_id' => 1, 'current' => '24412', 'phone' => '0244123456']]], 'fixes.0.phone'],
    'not a number, so not a removal' => [['fixes' => [['staff_id' => 1, 'current' => '24412', 'phone' => 'none']]], 'fixes.0.phone'],
    'unchanged' => [['fixes' => [['staff_id' => 1, 'current' => '+233244123456', 'phone' => '+233244123456']]], 'fixes.0.phone'],
    'the same staff member twice' => [['fixes' => [
        ['staff_id' => 1, 'current' => '1', 'phone' => '+233244123456'],
        ['staff_id' => 1, 'current' => '1', 'phone' => '+233244123457'],
    ]], 'fixes.0.staff_id'],
]);

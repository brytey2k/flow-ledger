<?php

declare(strict_types=1);

uses(Tests\TenantAppTestCase::class);
use App\Enums\PhoneNumberProblem;
use App\Models\Tenant\Activity;
use App\Models\Tenant\Staff;
use App\Services\TenantPhoneNumberService;

test('each kind of problem is listed with the right suggestion', function (string $phone, PhoneNumberProblem $problem, string|null $suggestion) {
    $staff = Staff::factory()->withBranch($this->branch)->create(['phone' => $phone]);

    expect(app(TenantPhoneNumberService::class)->problems($this->tenant))->toBe([[
        'staff_id' => $staff->id,
        'name' => $staff->full_name,
        'branch' => $this->branch->name,
        'phone' => $phone,
        'problem' => $problem,
        'suggestion' => $suggestion,
    ]]);
})->with([
    'dial code twice' => ['+233233244123456', PhoneNumberProblem::RepeatedDialCode, '+233244123456'],
    'dial code twice, another country' => ['+254254722000000', PhoneNumberProblem::RepeatedDialCode, '+254722000000'],
    'no country code' => ['244123456', PhoneNumberProblem::NoCountryCode, '+233244123456'],
    'no country code, with a zero' => ['0244123456', PhoneNumberProblem::NoCountryCode, '+233244123456'],
    'no plus' => ['233244123456', PhoneNumberProblem::NoCountryCode, '+233244123456'],
    'no country code, not nine digits' => ['24412', PhoneNumberProblem::NoCountryCode, null],
    'spaces' => ['+233 24 412 3456', PhoneNumberProblem::Formatting, '+233244123456'],
    'a zero after the dial code' => ['+2330244123456', PhoneNumberProblem::Formatting, '+233244123456'],
    'too short' => ['+23324412', PhoneNumberProblem::Invalid, null],
    'unreadable' => ['none', PhoneNumberProblem::Invalid, null],
]);

test('complete numbers, foreign numbers, empty numbers and deleted staff are not listed', function () {
    Staff::factory()->create(['phone' => '+233244123456']);
    Staff::factory()->create(['phone' => '+447911123456']);
    Staff::factory()->create(['phone' => null]);
    Staff::factory()->create(['phone' => '']);
    Staff::factory()->create(['phone' => '24412'])->delete();

    expect(app(TenantPhoneNumberService::class)->problems($this->tenant))->toBe([]);
});

test('a number two staff share is listed for both, without a suggestion', function () {
    Staff::factory()->count(2)->create(['phone' => '+233244123456']);

    $problems = app(TenantPhoneNumberService::class)->problems($this->tenant);

    expect($problems)->toHaveCount(2)
        ->and(array_column($problems, 'problem'))->toBe([PhoneNumberProblem::Shared, PhoneNumberProblem::Shared])
        ->and(array_column($problems, 'suggestion'))->toBe([null, null]);
});

test('only the given rows change, and the tenant log keeps the old and new number', function () {
    $fixed = Staff::factory()->create(['phone' => '244123456']);
    $cleared = Staff::factory()->create(['phone' => '+23324412']);
    $untouched = Staff::factory()->create(['phone' => '244123457']);

    $result = app(TenantPhoneNumberService::class)->apply($this->tenant, [
        ['staff_id' => $fixed->id, 'current' => '244123456', 'phone' => '+233244123456'],
        ['staff_id' => $cleared->id, 'current' => '+23324412', 'phone' => null],
    ], 'admin@example.com');

    expect($result)->toBe(['numbers_changed' => 2, 'numbers_skipped' => 0])
        ->and($fixed->fresh()->phone)->toBe('+233244123456')
        ->and($cleared->fresh()->phone)->toBeNull()
        ->and($untouched->fresh()->phone)->toBe('244123457');

    $activity = Activity::where('event', 'staff.phone_corrected')->where('subject_id', $fixed->id)->firstOrFail();
    expect($activity->properties->only(['old_phone', 'new_phone', 'by_landlord'])->all())
        ->toEqual(['old_phone' => '244123456', 'new_phone' => '+233244123456', 'by_landlord' => 'admin@example.com']);
});

test('a number changed meanwhile and a deleted staff member are skipped', function () {
    $changed = Staff::factory()->create(['phone' => '+233244000000']);
    $deleted = Staff::factory()->create(['phone' => '244123457']);
    $deleted->delete();

    $result = app(TenantPhoneNumberService::class)->apply($this->tenant, [
        ['staff_id' => $changed->id, 'current' => '244123456', 'phone' => '+233244123456'],
        ['staff_id' => $deleted->id, 'current' => '244123457', 'phone' => '+233244123457'],
    ], 'admin@example.com');

    expect($result)->toBe(['numbers_changed' => 0, 'numbers_skipped' => 2])
        ->and($changed->fresh()->phone)->toBe('+233244000000')
        ->and(Activity::where('event', 'staff.phone_corrected')->exists())->toBeFalse();
});

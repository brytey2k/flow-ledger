<?php

declare(strict_types=1);
use App\Enums\FeatureFlag;
use App\Features\AccountingIntegration;
use App\Features\DelegateIdentityToIdp;
use App\Features\LocalAuth;
use App\Features\MultiCurrency;
use App\Features\VerifyLoginWithIdp;

test('multi currency resolve returns false', function () {
    $feature = new MultiCurrency();
    expect($feature->resolve(null))->toBeFalse();
});
test('local auth resolve returns true', function () {
    $feature = new LocalAuth();
    expect($feature->resolve(null))->toBeTrue();
});
test('verify login with idp resolve returns false', function () {
    $feature = new VerifyLoginWithIdp();
    expect($feature->resolve(null))->toBeFalse();
});
test('delegate identity to idp resolve returns false', function () {
    $feature = new DelegateIdentityToIdp();
    expect($feature->resolve(null))->toBeFalse();
});
test('multi currency name matches enum', function () {
    $feature = new MultiCurrency();
    expect($feature->name)->toBe(FeatureFlag::MultiCurrency->value);
});
test('local auth name matches enum', function () {
    $feature = new LocalAuth();
    expect($feature->name)->toBe(FeatureFlag::LocalAuth->value);
});
test('verify login with idp name matches enum', function () {
    $feature = new VerifyLoginWithIdp();
    expect($feature->name)->toBe(FeatureFlag::VerifyLoginWithIdp->value);
});
test('delegate identity to idp name matches enum', function () {
    $feature = new DelegateIdentityToIdp();
    expect($feature->name)->toBe(FeatureFlag::DelegateIdentityToIdp->value);
});
test('accounting integration resolve returns true', function () {
    $feature = new AccountingIntegration();

    expect($feature->resolve(null))->toBeTrue();
});
test('accounting integration name matches enum', function () {
    $feature = new AccountingIntegration();

    expect($feature->name)->toBe(FeatureFlag::AccountingIntegration->value);
});
test('ussd features are off by default and their names match the enum', function (string $class, FeatureFlag $flag) {
    $feature = new $class();

    expect($feature->resolve(null))->toBeFalse()
        ->and($feature->name)->toBe($flag->value);
})->with([
    [App\Features\Ussd::class, FeatureFlag::Ussd],
    [App\Features\UssdSharedCodes::class, FeatureFlag::UssdSharedCodes],
]);

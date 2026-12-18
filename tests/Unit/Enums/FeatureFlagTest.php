<?php

declare(strict_types=1);
use App\Enums\FeatureFlag;
use App\Features\AccountingIntegration;
use App\Features\DelegateIdentityToIdp;
use App\Features\LocalAuth;
use App\Features\MultiCurrency;
use App\Features\Ussd;
use App\Features\UssdOwnCodes;
use App\Features\UssdSharedCodes;
use App\Features\VerifyLoginWithIdp;

test('feature class returns correct class for each case', function () {
    expect(FeatureFlag::MultiCurrency->featureClass())->toBe(MultiCurrency::class);
    expect(FeatureFlag::LocalAuth->featureClass())->toBe(LocalAuth::class);
    expect(FeatureFlag::VerifyLoginWithIdp->featureClass())->toBe(VerifyLoginWithIdp::class);
    expect(FeatureFlag::DelegateIdentityToIdp->featureClass())->toBe(DelegateIdentityToIdp::class);
    expect(FeatureFlag::AccountingIntegration->featureClass())->toBe(AccountingIntegration::class);
    expect(FeatureFlag::Ussd->featureClass())->toBe(Ussd::class);
    expect(FeatureFlag::UssdSharedCodes->featureClass())->toBe(UssdSharedCodes::class);
    expect(FeatureFlag::UssdOwnCodes->featureClass())->toBe(UssdOwnCodes::class);
});
test('label returns human readable name', function () {
    expect(FeatureFlag::MultiCurrency->label())->toBe('Multi-Currency');
    expect(FeatureFlag::LocalAuth->label())->toBe('Local Authentication');
    expect(FeatureFlag::VerifyLoginWithIdp->label())->toBe('Verify Login with IdP');
    expect(FeatureFlag::DelegateIdentityToIdp->label())->toBe('Delegate Identity to IdP');
    expect(FeatureFlag::AccountingIntegration->label())->toBe('Accounting Integration');
    expect(FeatureFlag::Ussd->label())->toBe('USSD');
    expect(FeatureFlag::UssdSharedCodes->label())->toBe('USSD: Shared Codes (paid by Flow Ledger)');
    expect(FeatureFlag::UssdOwnCodes->label())->toBe('USSD: Own Codes (add-on)');
});
test('cases returns all eight flags', function () {
    expect(FeatureFlag::cases())->toHaveCount(8);
});
test('billing sets every flag but the sign-in ones', function () {
    $setByBilling = array_values(array_filter(FeatureFlag::cases(), fn(FeatureFlag $flag) => $flag->isSetByBilling()));

    expect($setByBilling)->toBe([FeatureFlag::MultiCurrency, FeatureFlag::AccountingIntegration, FeatureFlag::Ussd, FeatureFlag::UssdSharedCodes, FeatureFlag::UssdOwnCodes]);
});

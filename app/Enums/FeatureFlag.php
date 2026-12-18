<?php

declare(strict_types=1);

namespace App\Enums;

use App\Features\AccountingIntegration;
use App\Features\DelegateIdentityToIdp;
use App\Features\LocalAuth;
use App\Features\MultiCurrency;
use App\Features\Ussd;
use App\Features\UssdOwnCodes;
use App\Features\UssdSharedCodes;
use App\Features\VerifyLoginWithIdp;

enum FeatureFlag: string
{
    case MultiCurrency = 'multiCurrency';
    case LocalAuth = 'localAuth';
    case VerifyLoginWithIdp = 'verifyLoginWithIdp';
    case DelegateIdentityToIdp = 'delegateIdentityToIdp';
    case AccountingIntegration = 'accountingIntegration';
    case Ussd = 'ussd';
    case UssdSharedCodes = 'ussdSharedCodes';
    case UssdOwnCodes = 'ussdOwnCodes';

    public function featureClass(): string
    {
        return match ($this) {
            self::MultiCurrency => MultiCurrency::class,
            self::LocalAuth => LocalAuth::class,
            self::VerifyLoginWithIdp => VerifyLoginWithIdp::class,
            self::DelegateIdentityToIdp => DelegateIdentityToIdp::class,
            self::AccountingIntegration => AccountingIntegration::class,
            self::Ussd => Ussd::class,
            self::UssdSharedCodes => UssdSharedCodes::class,
            self::UssdOwnCodes => UssdOwnCodes::class,
        };
    }

    /**
     * Whether Eazi billing sets the flag for a tenant it manages: every flag but the sign-in ones, which are about how
     * people sign in, not about what the tenant pays for.
     */
    public function isSetByBilling(): bool
    {
        return ! in_array($this, [self::LocalAuth, self::VerifyLoginWithIdp, self::DelegateIdentityToIdp], true);
    }

    public function label(): string
    {
        return __("landlord.flags.{$this->value}");
    }
}

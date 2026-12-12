<?php

declare(strict_types=1);

namespace App\Enums;

use App\Features\AccountingIntegration;
use App\Features\DelegateIdentityToIdp;
use App\Features\EaziHrIntegration;
use App\Features\LocalAuth;
use App\Features\MultiCurrency;
use App\Features\VerifyLoginWithIdp;

enum FeatureFlag: string
{
    case MultiCurrency = 'multiCurrency';
    case LocalAuth = 'localAuth';
    case VerifyLoginWithIdp = 'verifyLoginWithIdp';
    case DelegateIdentityToIdp = 'delegateIdentityToIdp';
    case AccountingIntegration = 'accountingIntegration';
    case EaziHrIntegration = 'eaziHrIntegration';

    public function featureClass(): string
    {
        return match ($this) {
            self::MultiCurrency => MultiCurrency::class,
            self::LocalAuth => LocalAuth::class,
            self::VerifyLoginWithIdp => VerifyLoginWithIdp::class,
            self::DelegateIdentityToIdp => DelegateIdentityToIdp::class,
            self::AccountingIntegration => AccountingIntegration::class,
            self::EaziHrIntegration => EaziHrIntegration::class,
        };
    }

    public function label(): string
    {
        return __("landlord.flags.{$this->value}");
    }
}

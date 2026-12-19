<?php

declare(strict_types=1);

namespace App\Enums;

/** What became of entitlements billing sent. */
enum BillingReceipt: string
{
    case Stored = 'stored';
    /** Not newer than the version already stored: ignored. */
    case Stale = 'stale';
    /** No tenant has the IAM tenant id. */
    case UnknownTenant = 'unknown_tenant';
}

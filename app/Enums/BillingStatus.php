<?php

declare(strict_types=1);

namespace App\Enums;

/** Where a tenant's Flow Ledger subscription stands in Eazi billing. */
enum BillingStatus: string
{
    case Trialing = 'trialing';
    case Active = 'active';
    case PastDue = 'past_due';
    case Suspended = 'suspended';
    case Cancelled = 'cancelled';
}

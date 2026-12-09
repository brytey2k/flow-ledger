<?php

declare(strict_types=1);

namespace App\Enums;

enum TenantFixUp: string
{
    case ForceCancelRequest = 'force-cancel-request';
    case ReopenRetirement = 'reopen-retirement';
    case ReverseDisbursement = 'reverse-disbursement';
    case ResendRetirementReminders = 'resend-retirement-reminders';

    public function label(): string
    {
        return __("landlord.fix_ups.items.{$this->value}.label");
    }

    public function description(): string
    {
        return __("landlord.fix_ups.items.{$this->value}.description");
    }
}

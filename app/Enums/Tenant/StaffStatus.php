<?php

declare(strict_types=1);

namespace App\Enums\Tenant;

/** A staff member's employment status. Only active staff may raise new payment requests. */
enum StaffStatus: string
{
    case Active = 'active';
    case Suspended = 'suspended';
    case Terminated = 'terminated';

    public function label(): string
    {
        return __("staff.statuses.{$this->value}");
    }
}

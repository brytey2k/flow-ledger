<?php

declare(strict_types=1);

namespace App\Enums\Tenant;

/** A staff member's employment, as Eazi HR keeps it. Only active staff may raise payment requests. */
enum EmploymentStatus: string
{
    case Active = 'active';
    case Suspended = 'suspended';
    case Terminated = 'terminated';
}

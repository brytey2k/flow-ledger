<?php

declare(strict_types=1);

namespace App\Enums;

/** Where someone stands with USSD. */
enum PhoneAccountStatus: string
{
    case Off = 'off';
    case Pending = 'pending';
    /** The activation code ran out of time or of attempts. */
    case Expired = 'expired';
    case Active = 'active';
    case Locked = 'locked';
}

<?php

declare(strict_types=1);

namespace App\Enums;

/** A change to someone's USSD access that they are emailed about, and that the workspace's activity log keeps. */
enum PhoneAccountEvent: string
{
    case Activated = 'activated';
    case PinChanged = 'pin_changed';
    case Locked = 'locked';
    case TurnedOff = 'turned_off';

    public function logMessage(): string
    {
        return match ($this) {
            self::Activated => 'USSD activated',
            self::PinChanged => 'USSD PIN changed',
            self::Locked => 'USSD locked after too many wrong PINs',
            self::TurnedOff => 'USSD turned off',
        };
    }
}

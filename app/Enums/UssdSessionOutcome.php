<?php

declare(strict_types=1);

namespace App\Enums;

enum UssdSessionOutcome: string
{
    case Finished = 'finished';
    case Dropped = 'dropped';
    case NotRegistered = 'not_registered';
    case Locked = 'locked';
}

<?php

declare(strict_types=1);

namespace App\Enums;

/** Why a caller can't request an advance. Each value has its wording in `ussd.dial.advance_problems`. */
enum UssdAdvanceProblem: string
{
    case NoPermission = 'no_permission';
    case NoBranch = 'no_branch';
    case NoCurrency = 'no_currency';
    case NoWorkflow = 'no_workflow';
    /** Eazi billing has the organisation suspended or cancelled: nothing new can be added. */
    case OnHold = 'on_hold';
}

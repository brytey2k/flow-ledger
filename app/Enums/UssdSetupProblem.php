<?php

declare(strict_types=1);

namespace App\Enums;

/** Why someone can't set up USSD yet. */
enum UssdSetupProblem: string
{
    case NoStaffRecord = 'no_staff_record';
    case NoBranch = 'no_branch';
    case NoPhone = 'no_phone';
    case NotGhanaNumber = 'not_ghana_number';
    case SharedNumber = 'shared_number';
    case NoCodes = 'no_codes';

    public function message(): string
    {
        return __("ussd.problems.{$this->value}");
    }
}

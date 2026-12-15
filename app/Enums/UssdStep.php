<?php

declare(strict_types=1);

namespace App\Enums;

/** The question a USSD caller is answering. */
enum UssdStep: string
{
    case Activate = 'activate';
    case ChooseOrganisation = 'choose_organisation';
    case Pin = 'pin';

    // Everything from here on is reached only with the right PIN.
    case MainMenu = 'main_menu';
    case AdvanceAmount = 'advance_amount';
    case AdvancePurpose = 'advance_purpose';
    case AdvanceConfirm = 'advance_confirm';
    case Requests = 'requests';
    case RequestDetail = 'request_detail';
    case RetirementsMenu = 'retirements_menu';
    case AdvancesToRetire = 'advances_to_retire';
    case AdvanceToRetireDetail = 'advance_to_retire_detail';
    case Retirements = 'retirements';
    case RetirementDetail = 'retirement_detail';
}

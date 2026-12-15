<?php

declare(strict_types=1);

namespace App\Enums;

/** The question a USSD caller is answering. */
enum UssdStep: string
{
    case Activate = 'activate';
    case ChooseOrganisation = 'choose_organisation';
    case Pin = 'pin';
}

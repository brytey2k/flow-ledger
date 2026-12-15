<?php

declare(strict_types=1);

namespace App\Enums\Tenant;

/** Why a request can't be submitted for approval, though nothing is wrong with the request itself. */
enum WorkflowSetupProblem: string
{
    case NoTemplate = 'no_template';
    case NoStages = 'no_stages';
}

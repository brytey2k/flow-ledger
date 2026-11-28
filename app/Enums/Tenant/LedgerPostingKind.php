<?php

declare(strict_types=1);

namespace App\Enums\Tenant;

enum LedgerPostingKind: string
{
    case Entry = 'entry';
    case Reversal = 'reversal';
}

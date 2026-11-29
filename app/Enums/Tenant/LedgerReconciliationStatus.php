<?php

declare(strict_types=1);

namespace App\Enums\Tenant;

/** How a month's journals compared with Business, or `Failed` when Business couldn't be read. */
enum LedgerReconciliationStatus: string
{
    case Matched = 'matched';
    case Differences = 'differences';
    case Failed = 'failed';
}

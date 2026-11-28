<?php

declare(strict_types=1);

namespace App\Enums\Tenant;

/**
 * Where a journal owed to Business stands. Postings start as `Pending`; the rest mirror what Business reports
 * back about the journal, plus `AwaitingMapping` (a flow-ledger account has no Business account picked yet),
 * `Unprepared` (flow-ledger could not build the journal, so the movement went through without it until it is
 * prepared again), and `Conflict` and `Invalid` (Business refused the submission itself, so it needs a person to
 * look at it).
 */
enum LedgerPostingStatus: string
{
    case AwaitingMapping = 'awaiting_mapping';
    case Pending = 'pending';
    case Unprepared = 'unprepared';
    case Received = 'received';
    case Posted = 'posted';
    case Blocked = 'blocked';
    case Failed = 'failed';
    case Rejected = 'rejected';
    case Reversed = 'reversed';
    case Conflict = 'conflict';
    case Invalid = 'invalid';
}

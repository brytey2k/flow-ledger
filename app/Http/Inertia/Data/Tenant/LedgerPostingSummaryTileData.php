<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Enums\Tenant\LedgerPostingStatus;
use Spatie\LaravelData\Data;

/**
 * One of the tiles above the ledger postings list: how many journals are in a kind of trouble.
 */
final class LedgerPostingSummaryTileData extends Data
{
    public function __construct(
        /** Which tile: awaiting_mapping, stale, attention or review (keys under accounting.postings.summary). */
        public string $key,
        public int $value,
        /** The status the tile links the list to. */
        public LedgerPostingStatus $status,
    ) {}
}

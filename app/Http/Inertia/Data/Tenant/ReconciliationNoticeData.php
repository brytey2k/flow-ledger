<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use Spatie\LaravelData\Data;

/**
 * The notice at the top of the reconciliation page: how the month's last run went.
 */
final class ReconciliationNoticeData extends Data
{
    public function __construct(
        /** The alert's colour: success, info, warning or danger. */
        public string $tone,
        public string $message,
        /** When the month was last reconciled, in words: "Last reconciled 3 hours ago."; null when it never was. */
        public string|null $ranAt,
    ) {}
}

<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use Spatie\LaravelData\Data;

/**
 * The month whose last reconciliation disagreed with Business, or could not read it.
 */
final class LedgerReconciliationAlertData extends Data
{
    public function __construct(
        /** As the reconciliation page takes it in its URL: "2026-11". */
        public string $month,
        /** The month in words, in the user's language: "November 2026". */
        public string $label,
    ) {}
}

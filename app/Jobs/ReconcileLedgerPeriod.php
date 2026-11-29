<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Tenant;
use App\Services\LedgerReconciliationService;
use Carbon\CarbonImmutable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

/** Reconciles one month for one tenant when someone asks for it now, rather than waiting for the nightly run. */
class ReconcileLedgerPeriod implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    public int $tries = 1;

    /** Below the queue connection's retry_after (90s); a month is a handful of requests to Business. */
    public int $timeout = 80;

    /** Stops repeated clicks from stacking runs of the same month. */
    public int $uniqueFor = 120;

    public function __construct(
        public readonly string $tenantId,
        public readonly string $month,
    ) {}

    public function uniqueId(): string
    {
        return "{$this->tenantId}:{$this->month}";
    }

    public function handle(LedgerReconciliationService $reconciliation): void
    {
        $tenant = Tenant::query()->findOrFail($this->tenantId);
        if ($tenant->isSuspended()) {
            return;
        }

        $tenant->run(fn() => $reconciliation->reconcile(CarbonImmutable::createFromFormat('!Y-m', $this->month) ?: CarbonImmutable::now()));
    }
}

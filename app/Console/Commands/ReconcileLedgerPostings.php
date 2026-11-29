<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Models\Tenant\LedgerReconciliation;
use App\Services\LedgerReconciliationService;
use Carbon\CarbonImmutable;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Stancl\Tenancy\Concerns\HasATenantsOption;
use Throwable;

#[Signature('accounting:reconcile {--month= : The month to reconcile, as YYYY-MM; by default this month and last}')]
#[Description("Reconcile each tenant's journals with Business, for every tenant with the accounting integration on")]
class ReconcileLedgerPostings extends Command
{
    use HasATenantsOption;

    public function handle(LedgerReconciliationService $reconciliation): int
    {
        $month = $this->option('month');
        if (is_string($month) && CarbonImmutable::canBeCreatedFromFormat($month, 'Y-m') === false) {
            $this->error('The month must be given as YYYY-MM.');

            return self::FAILURE;
        }

        // Last month too, so journals Business posted or changed after the month ended are caught.
        $months = is_string($month)
            ? [CarbonImmutable::createFromFormat('!Y-m', $month) ?: CarbonImmutable::now()]
            : [CarbonImmutable::now()->startOfMonth()->subMonth(), CarbonImmutable::now()->startOfMonth()];
        $failed = false;

        foreach ($this->getTenants() as $tenant) {
            assert($tenant instanceof Tenant);
            if ($tenant->isSuspended()) {
                continue;
            }

            foreach ($months as $period) {
                try {
                    /** @var LedgerReconciliation|null $result */
                    $result = $tenant->run(fn() => $reconciliation->reconcile($period));
                    $this->info($result === null
                        ? "Skipped tenant {$tenant->id}: the accounting integration is off."
                        : "Reconciled {$period->format('Y-m')} for tenant {$tenant->id}: {$result->status->value}.");
                } catch (Throwable $exception) {
                    report($exception);
                    $this->error("Reconciliation of {$period->format('Y-m')} failed for tenant {$tenant->id}.");
                    $failed = true;
                }
            }
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}

<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\Tenant\PayrollDeductionStatus;
use App\Models\Tenant;
use App\Models\Tenant\PayrollDeductionRequest;
use App\Services\EaziHrIntegrationService;
use App\Services\PayrollDeductionService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Stancl\Tenancy\Concerns\HasATenantsOption;
use Throwable;

#[Signature('eazi-hr:sync-deductions')]
#[Description('Read back the status of payroll deduction requests from eazi-hr, and send again any not yet delivered, for every tenant with the integration on')]
class SyncPayrollDeductions extends Command
{
    use HasATenantsOption;

    /** A queued request untouched this long has lost its job (its tries ran out) and is queued again. */
    private const int RESEND_AFTER_MINUTES = 30;

    public function handle(EaziHrIntegrationService $integration, PayrollDeductionService $deductions): int
    {
        $failed = false;

        foreach ($this->getTenants() as $tenant) {
            assert($tenant instanceof Tenant);
            if ($tenant->isSuspended()) {
                continue;
            }

            try {
                /** @var array{0: int, 1: int, 2: int} $counts */
                $counts = $tenant->run(fn(): array => $integration->isActive() ? $this->sync($deductions) : [0, 0, 0]);
                [$updated, $resent, $errors] = $counts;
                $this->info("Updated {$updated} and resent {$resent} deduction request(s) for tenant {$tenant->id}.");
                if ($errors > 0) {
                    $this->warn("{$errors} deduction request(s) could not be checked for tenant {$tenant->id}.");
                }
            } catch (Throwable $exception) {
                report($exception);
                $this->error("Deduction request sync failed for tenant {$tenant->id}.");
                $failed = true;
            }
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }

    /** @return array{0: int, 1: int, 2: int} updated, resent, could not be checked */
    private function sync(PayrollDeductionService $deductions): array
    {
        $updated = 0;
        $errors = 0;

        $polled = PayrollDeductionRequest::query()
            ->whereIn('status', [PayrollDeductionStatus::Pending, PayrollDeductionStatus::Accepted, PayrollDeductionStatus::Recovering])
            ->orderBy('id')
            ->lazyById(100);

        foreach ($polled as $deduction) {
            try {
                $updated += $deductions->poll($deduction) ? 1 : 0;
            } catch (Throwable $exception) {
                report($exception);
                $errors++;
            }
        }

        $stale = PayrollDeductionRequest::query()
            ->where('status', PayrollDeductionStatus::Queued)
            ->where('updated_at', '<=', now()->subMinutes(self::RESEND_AFTER_MINUTES))
            ->get();

        foreach ($stale as $deduction) {
            $deduction->touch();
            $deductions->dispatch($deduction);
        }

        return [$updated, $stale->count(), $errors];
    }
}

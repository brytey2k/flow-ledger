<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Tenant;
use App\Services\PayrollDeductionService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

/**
 * Sends one payroll deduction request to eazi-hr, trying again with a growing wait while eazi-hr cannot be reached.
 * A request still unsent after the last try is queued again by the scheduled `eazi-hr:sync-deductions`.
 */
class SendPayrollDeductionRequest implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    /** Below the queue connection's retry_after (90s), so a stuck send is not picked up by a second worker. */
    public int $timeout = 60;

    /** Stops the scheduled resend from stacking duplicate jobs for one request. */
    public int $uniqueFor = 3600;

    public function __construct(
        public readonly string $tenantId,
        public readonly int $deductionId,
    ) {}

    public function tries(): int
    {
        return count($this->backoff()) + 1;
    }

    /** @return list<int> */
    public function backoff(): array
    {
        $backoff = config('eazi-hr.retry_backoff');

        return is_array($backoff) ? array_values(array_map(static fn(mixed $seconds): int => is_numeric($seconds) ? (int) $seconds : 60, $backoff)) : [60];
    }

    public function uniqueId(): string
    {
        return "{$this->tenantId}:{$this->deductionId}";
    }

    public function handle(PayrollDeductionService $deductions): void
    {
        $tenant = Tenant::query()->findOrFail($this->tenantId);
        if ($tenant->isSuspended()) {
            return;
        }

        $tenant->run(fn() => $deductions->send($this->deductionId));
    }
}

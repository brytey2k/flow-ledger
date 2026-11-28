<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Tenant;
use App\Services\LedgerDeliveryService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

/**
 * Sends one recorded journal to Business. It tries once: a journal that can't be sent yet keeps its own
 * next-attempt time, and the scheduled recovery queues it again then.
 */
class SendLedgerPostingToAccounting implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    public int $tries = 1;

    /** Below the queue connection's retry_after (90s), so a stuck send is not picked up by a second worker. */
    public int $timeout = 60;

    /** Stops the every-minute recovery from stacking duplicate jobs for one journal. */
    public int $uniqueFor = 60;

    public function __construct(
        public readonly string $tenantId,
        public readonly int $postingId,
    ) {}

    public function uniqueId(): string
    {
        return "{$this->tenantId}:{$this->postingId}";
    }

    public function handle(LedgerDeliveryService $delivery): void
    {
        $tenant = Tenant::query()->findOrFail($this->tenantId);
        if ($tenant->isSuspended()) {
            return;
        }

        $tenant->run(fn() => $delivery->send($this->postingId));
    }
}

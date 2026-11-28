<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Services\LedgerStatusSyncService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Stancl\Tenancy\Concerns\HasATenantsOption;
use Throwable;

#[Signature('accounting:sync')]
#[Description("Bring each journal's status up to date from Business's change feed, for every tenant with the accounting integration on")]
class SyncLedgerPostings extends Command
{
    use HasATenantsOption;

    public function handle(LedgerStatusSyncService $sync): int
    {
        $failed = false;

        foreach ($this->getTenants() as $tenant) {
            assert($tenant instanceof Tenant);
            if ($tenant->isSuspended()) {
                continue;
            }

            try {
                /** @var int $updated */
                $updated = $tenant->run(fn(): int => $sync->sync());
                $this->info("Updated {$updated} journal(s) for tenant {$tenant->id}.");
            } catch (Throwable $exception) {
                report($exception);
                $this->error("Journal status sync failed for tenant {$tenant->id}.");
                $failed = true;
            }
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}

<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\Tenant\LedgerPostingStatus;
use App\Models\Tenant;
use App\Models\Tenant\LedgerPosting;
use App\Services\AccountingIntegrationService;
use App\Services\LedgerDeliveryService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Stancl\Tenancy\Concerns\HasATenantsOption;
use Throwable;

#[Signature('accounting:recover {--limit=100 : Most journals queued per tenant}')]
#[Description('Queue journals that are due to be sent to Business, for every tenant with the accounting integration on')]
class RecoverLedgerPostings extends Command
{
    use HasATenantsOption;

    public function handle(AccountingIntegrationService $integration, LedgerDeliveryService $delivery): int
    {
        $limit = max(1, min(1000, (int) $this->option('limit')));
        $failed = false;

        foreach ($this->getTenants() as $tenant) {
            assert($tenant instanceof Tenant);
            if ($tenant->isSuspended()) {
                continue;
            }

            try {
                $tenant->run(function () use ($integration, $delivery, $limit, $tenant): void {
                    if (! $integration->isActive()) {
                        return;
                    }

                    $postings = LedgerPosting::query()
                        ->whereIn('status', [LedgerPostingStatus::Pending, LedgerPostingStatus::AwaitingMapping])
                        ->whereNull('receipt_id')
                        ->where(fn($query) => $query->whereNull('next_attempt_at')->orWhere('next_attempt_at', '<=', now()))
                        ->orderBy('id')
                        ->limit($limit)
                        ->get();

                    $postings->each(fn(LedgerPosting $posting) => $delivery->queue($posting));

                    $this->info("Queued {$postings->count()} journal(s) for tenant {$tenant->id}.");
                });
            } catch (Throwable $exception) {
                report($exception);
                $this->error("Journal recovery failed for tenant {$tenant->id}.");
                $failed = true;
            }
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}

<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Models\Tenant\Staff;
use App\Services\BillingClient;
use App\Services\BillingEntitlementService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Stancl\Tenancy\Concerns\HasATenantsOption;
use Throwable;

#[Signature('billing:report-counts')]
#[Description('Report each tenant\'s active staff members to Eazi billing, which charges by the highest count in a period')]
class ReportBillingCounts extends Command
{
    use HasATenantsOption;

    public function handle(BillingClient $billing): int
    {
        if (! BillingEntitlementService::isEnabled()) {
            $this->info('Billing is switched off (BILLING_ENABLED): nothing reported.');

            return self::SUCCESS;
        }

        $counts = [];

        $this->getTenants()->each(function (mixed $tenant) use (&$counts): void {
            assert($tenant instanceof Tenant);
            $iamTenantId = $tenant->getAttribute('idp_tenant_id');

            // Billing knows tenants by their IAM id; one without it, or still being created, isn't billed.
            if (! is_string($iamTenantId) || $iamTenantId === '' || ! $tenant->isProvisioned()) {
                return;
            }

            try {
                /** @var int $staff */
                $staff = $tenant->run(static fn(): int => Staff::query()->count());
                $counts[] = ['iam_tenant_id' => $iamTenantId, 'quantity' => $staff];
            } catch (Throwable $e) {
                report($e);
                $this->warn("Could not count {$tenant->tenantId()}'s staff.");
            }
        });

        $recorded = 0;
        $unknown = [];

        foreach (array_chunk($counts, BillingClient::COUNTS_PER_CALL) as $chunk) {
            $result = $billing->reportCounts($chunk);
            $recorded += $result['recorded'];
            $unknown = [...$unknown, ...$result['unknown']];
        }

        $this->info('Reported ' . count($counts) . " tenant(s); billing recorded {$recorded}.");

        if ($unknown !== []) {
            $this->warn('Billing has no subscription for: ' . implode(', ', $unknown));
        }

        return self::SUCCESS;
    }
}

<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\BillingClient;
use App\Services\BillingEntitlementService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;

#[Signature('billing:pull-entitlements')]
#[Description('Fetch every tenant\'s entitlements from Eazi billing and apply them as pushes are, so a missed push corrects itself')]
class PullBillingEntitlements extends Command
{
    public function handle(BillingClient $billing, BillingEntitlementService $entitlements): int
    {
        if (! BillingEntitlementService::isEnabled()) {
            $this->info('Billing is switched off (BILLING_ENABLED): nothing pulled.');

            return self::SUCCESS;
        }

        $tally = ['stored' => 0, 'stale' => 0, 'unknown_tenant' => 0];
        $invalid = 0;
        $page = 1;

        do {
            $result = $billing->entitlementsPage($page);

            foreach ($result['data'] as $payload) {
                try {
                    $receipt = $entitlements->receive($payload);
                    $tally[$receipt->value]++;
                } catch (ValidationException $e) {
                    $invalid++;
                    report($e);
                }
            }

            $page = $result['next_page'];
        } while ($page !== null);

        $this->info("Stored {$tally['stored']}, already up to date {$tally['stale']}, unknown tenant {$tally['unknown_tenant']}, invalid {$invalid}.");

        return self::SUCCESS;
    }
}

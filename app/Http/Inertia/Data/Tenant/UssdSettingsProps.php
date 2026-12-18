<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Http\Inertia\Data\UssdCallbackData;
use App\Http\Inertia\Data\UssdChannelData;
use App\Http\Inertia\Data\UssdUsageData;
use Spatie\LaravelData\Data;

/**
 * The props of Tenant/Ussd/Settings.
 */
final class UssdSettingsProps extends Data
{
    /**
     * @param list<UssdChannelData> $codes
     * @param list<UssdCodeData> $sharedCodes
     * @param UssdCallbackData|null $callback
     * @param string $defaultIps
     * @param string|null $maximumAmount
     * @param UssdUsageData $usage
     * @param bool $ownCodesIncluded
     */
    public function __construct(
        public array $codes,
        /** Flow Ledger's own codes, when this tenant's staff may dial them too. */
        public array $sharedCodes,
        public UssdCallbackData|null $callback,
        /** The provider's known addresses, one per line, to start a new code with. */
        public string $defaultIps,
        public string|null $maximumAmount,
        public UssdUsageData $usage,
        /** Whether the tenant has the own-codes add-on: without it, its own codes can't be added or dialled. */
        public bool $ownCodesIncluded,
    ) {}
}

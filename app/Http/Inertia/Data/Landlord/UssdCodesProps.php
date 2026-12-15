<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Landlord;

use App\Http\Inertia\Data\UssdCallbackData;
use App\Http\Inertia\Data\UssdChannelData;
use App\Http\Inertia\Data\UssdUsageData;
use Spatie\LaravelData\Data;

/**
 * The props of Landlord/UssdCodes/Index.
 */
final class UssdCodesProps extends Data
{
    /**
     * @param list<UssdChannelData> $codes
     * @param UssdCallbackData|null $callback
     * @param string $defaultIps
     * @param UssdUsageData $usage
     */
    public function __construct(
        public array $codes,
        public UssdCallbackData|null $callback,
        /** The provider's known addresses, one per line, to start a new code with. */
        public string $defaultIps,
        public UssdUsageData $usage,
    ) {}
}

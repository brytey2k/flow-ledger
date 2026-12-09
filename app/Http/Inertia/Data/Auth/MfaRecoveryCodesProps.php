<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Auth;

use Spatie\LaravelData\Data;

/**
 * The props of the page showing new recovery codes once: Tenant/Account/RecoveryCodes and
 * Landlord/Account/RecoveryCodes.
 */
final class MfaRecoveryCodesProps extends Data
{
    /**
     * @param list<string> $codes
     * @param string $homeUrl where "I've saved them" goes
     */
    public function __construct(
        public array $codes,
        public string $homeUrl,
    ) {}
}

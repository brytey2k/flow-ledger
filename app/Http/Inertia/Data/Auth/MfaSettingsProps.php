<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Auth;

use Spatie\LaravelData\Data;

/**
 * The props of the signed-in person's two-step verification page: Tenant/Account/TwoStep and Landlord/Account/TwoStep.
 */
final class MfaSettingsProps extends Data
{
    /**
     * @param bool $managedExternally signed in through single sign-on: that account's two-step verification applies
     * @param string|null $idpUrl the single sign-on account, when managed externally
     * @param bool $enabled whether two-step verification is on
     * @param MfaSetupData|null $setup what setting it up shows, while it is off
     * @param int|null $remainingRecoveryCodes the unused recovery codes, while it is on
     * @param bool $mayDisable whether it may be turned off (a workspace can require it)
     */
    public function __construct(
        public bool $managedExternally,
        public string|null $idpUrl,
        public bool $enabled,
        public MfaSetupData|null $setup,
        public int|null $remainingRecoveryCodes,
        public bool $mayDisable,
    ) {}
}

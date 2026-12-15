<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use Spatie\LaravelData\Data;

/**
 * The props of the signed-in person's USSD page, Tenant/Account/Ussd.
 */
final class UssdAccountProps extends Data
{
    /**
     * @param string $status off, pending, expired, active or locked (App\Enums\PhoneAccountStatus)
     * @param string|null $problem why they can't set a PIN yet
     * @param string|null $phone the number on their staff record
     * @param list<UssdCodeData> $codes the codes they can dial
     * @param string|null $activationCode the code to dial in, shown only in the session that asked for it
     * @param string|null $activationExpiresAt while a code is waiting to be dialled in
     */
    public function __construct(
        public string $status,
        public string|null $problem,
        public string|null $phone,
        public array $codes,
        public string|null $activationCode,
        public string|null $activationExpiresAt,
    ) {}
}

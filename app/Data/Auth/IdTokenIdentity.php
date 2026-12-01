<?php

declare(strict_types=1);

namespace App\Data\Auth;

/**
 * What a validated IdP ID token says about the sign-in itself: who (`sub`), how (`amr`, RFC 8176) and when
 * (`auth_time`). Unlike SsoUserClaimsDto, which comes from userinfo, this is signed per sign-in, so it is what
 * proves a second step was taken.
 */
final readonly class IdTokenIdentity
{
    /** The `amr` value the IdP adds when the sign-in included a second step. */
    public const string SECOND_STEP = 'mfa';

    /** @param list<string> $amr */
    public function __construct(
        public string $sub,
        public array $amr = [],
        public int|null $authTime = null,
    ) {}

    public function usedSecondStep(): bool
    {
        return in_array(self::SECOND_STEP, $this->amr, true);
    }
}

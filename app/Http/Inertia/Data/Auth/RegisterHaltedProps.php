<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Auth;

use Spatie\LaravelData\Data;

/**
 * The props of Auth/Landlord/RegisterHalted: self-service sign-up is paused.
 */
final class RegisterHaltedProps extends Data
{
    /**
     * @param string $orgUrl the company's site, to get in touch about an organization
     */
    public function __construct(
        public string $orgUrl,
    ) {}
}

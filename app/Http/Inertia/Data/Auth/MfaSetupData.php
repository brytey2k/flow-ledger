<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Auth;

use Spatie\LaravelData\Data;

/**
 * What setting up two-step verification shows: the QR code for the authenticator app, and the secret to type in.
 */
final class MfaSetupData extends Data
{
    /**
     * @param string $qrSvg the QR code as an SVG document, drawn by MfaService from the secret (not user input)
     * @param string $secret the secret in groups of four, as it is easiest to type
     */
    public function __construct(
        public string $qrSvg,
        public string $secret,
    ) {}

    /**
     * @param array{secret: string, qrSvg: string} $setup from MfaService::beginEnrolment()
     */
    public static function fromEnrolment(array $setup): self
    {
        return new self(qrSvg: $setup['qrSvg'], secret: trim(chunk_split($setup['secret'], 4, ' ')));
    }
}

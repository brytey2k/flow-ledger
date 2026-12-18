<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\BillingEntitlementService;
use App\Support\BillingSignature;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets in only what Eazi billing signed: an HMAC-SHA256 of "{timestamp}.{raw body}" with the shared secret, sent with a
 * timestamp no more than five minutes from now. While BILLING_ENABLED is off every call gets 503.
 */
final class VerifyBillingSignature
{
    public const string ALIAS = 'billing.signed';

    /**
     * @param Request $request
     * @param Closure(Request): Response $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! BillingEntitlementService::isEnabled()) {
            return response()->json(['message' => 'Billing is switched off.'], 503);
        }

        $isValid = BillingSignature::verify(
            $request->getContent(),
            config()->string('billing.secret'),
            $request->header(BillingSignature::TIMESTAMP_HEADER),
            $request->header(BillingSignature::SIGNATURE_HEADER),
        );

        if (! $isValid) {
            return response()->json(['message' => 'Invalid signature.'], 401);
        }

        return $next($request);
    }
}

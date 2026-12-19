<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Enums\BillingReceipt;
use App\Http\Controllers\Controller;
use App\Services\BillingEntitlementService;
use App\Support\BillingSignature;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * Eazi billing's push of one tenant's entitlements (signature checked by VerifyBillingSignature). A 2xx tells billing
 * it is stored; an unknown tenant gets 404, so it shows as failed in billing's delivery log. Billing retries anything
 * else.
 */
class BillingEntitlementsWebhookController extends Controller
{
    public function __invoke(Request $request, BillingEntitlementService $entitlements): JsonResponse
    {
        $payload = json_decode($request->getContent(), true);

        try {
            $receipt = $entitlements->receive(is_array($payload) ? $payload : []);
        } catch (ValidationException $e) {
            return response()->json(['message' => $e->getMessage(), 'errors' => $e->errors()], 422);
        }

        Log::info('Billing entitlements received.', [
            'delivery_id' => $request->header(BillingSignature::DELIVERY_HEADER),
            'receipt' => $receipt->value,
        ]);

        return match ($receipt) {
            BillingReceipt::UnknownTenant => response()->json(['message' => 'No tenant has this IAM tenant id.'], 404),
            BillingReceipt::Stale => response()->json(['status' => 'ignored', 'message' => 'A version as new is already stored.']),
            BillingReceipt::Stored => response()->json(['status' => 'stored']),
        };
    }
}

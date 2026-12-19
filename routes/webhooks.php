<?php

declare(strict_types=1);

use App\Http\Controllers\Api\BillingEntitlementsWebhookController;
use App\Http\Middleware\VerifyBillingSignature;
use Illuminate\Support\Facades\Route;

/*
 * Central-domain webhooks, at the paths their senders expect: the api middleware group (no session, no CSRF) without
 * the /api prefix.
 */

Route::post('/webhooks/billing/entitlements', BillingEntitlementsWebhookController::class)
    ->middleware([VerifyBillingSignature::ALIAS, 'throttle:600,1'])
    ->name('webhooks.billing.entitlements');

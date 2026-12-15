<?php

declare(strict_types=1);

use App\Enums\UssdProvider;
use App\Http\Controllers\Api\ArkeselUssdController;
use App\Http\Controllers\Api\IdpTenantProvisionController;
use App\Http\Middleware\ResolveUssdChannel;
use Illuminate\Support\Facades\Route;

/*
 * Central-domain API routes. Tenant API routes live in routes/api.tenant.php
 * and are mapped by the TenancyServiceProvider.
 */

Route::post('/idp/tenants', [IdpTenantProvisionController::class, 'store'])
    ->name('api.idp.tenants.store');

// One address for every tenant's codes and the shared ones: the token says which code is being dialled.
Route::post('/ussd/arkesel/{token}', ArkeselUssdController::class)
    ->middleware(ResolveUssdChannel::ALIAS . ':' . UssdProvider::Arkesel->value)
    ->name('api.ussd.arkesel');

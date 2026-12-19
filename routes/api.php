<?php

declare(strict_types=1);

use App\Enums\UssdProvider;
use App\Http\Controllers\Api\ArkeselUssdController;
use App\Http\Controllers\Api\EaziHr\EaziHrEmployeeController;
use App\Http\Controllers\Api\EaziHr\EaziHrStaffListController;
use App\Http\Controllers\Api\EaziHr\EaziHrSyncStateController;
use App\Http\Controllers\Api\IdpTenantProvisionController;
use App\Http\Middleware\AuthenticateEaziHrClient;
use App\Http\Middleware\InitializeTenancyByIamClientToken;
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

/*
 * Staff records from Eazi HR, for every organisation at this one address: the IAM token's `flow-ledger|<IAM tenant>`
 * audience picks the organisation, and the token is then verified against it (AuthenticateEaziHrClient).
 */
foreach (config()->array('tenancy.central_domains') as $domain) {
    if (! is_string($domain)) {
        continue;
    }

    Route::domain($domain)
        ->prefix('v1/integrations/eazi-hr')
        ->name('api.eazi-hr.')
        ->middleware([
            'throttle:' . config()->integer('eazi-hr.ip_requests_per_minute') . ',1',
            InitializeTenancyByIamClientToken::class,
            'tenant.active',
            AuthenticateEaziHrClient::class,
        ])
        ->group(static function (): void {
            Route::get('/state', [EaziHrSyncStateController::class, 'show'])->name('state.show');
            Route::put('/state', [EaziHrSyncStateController::class, 'update'])->name('state.update');
            Route::get('/employees', [EaziHrStaffListController::class, 'index'])->name('employees.index');
            Route::put('/employees/local/{localId}/kept-out', [EaziHrStaffListController::class, 'keptOut'])
                ->where('localId', '[1-9][0-9]{0,18}')
                ->name('employees.kept-out');
            Route::put('/employees/{externalId}', EaziHrEmployeeController::class)
                ->whereUuid('externalId')
                ->name('employees.upsert');
        });
}

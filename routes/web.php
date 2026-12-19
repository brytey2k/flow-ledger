<?php

declare(strict_types=1);

use App\Http\Controllers\Web\Auth\BackchannelLogoutController;
use App\Http\Controllers\Web\Auth\SsoController;
use App\Http\Controllers\Web\Landlord\Auth\LoginController;
use App\Http\Controllers\Web\Landlord\Auth\MfaChallengeController;
use App\Http\Controllers\Web\Landlord\Auth\MfaSettingsController;
use App\Http\Controllers\Web\Landlord\Auth\RegisterHaltedController;
use App\Http\Controllers\Web\Landlord\DocumentationController;
use App\Http\Controllers\Web\Landlord\HomeController;
use App\Http\Controllers\Web\Landlord\LocaleController;
use App\Http\Controllers\Web\Landlord\PermissionsController;
use App\Http\Controllers\Web\Landlord\PlatformHeartbeatController;
use App\Http\Controllers\Web\Landlord\PlatformOverviewController;
use App\Http\Controllers\Web\Landlord\TenantAnnouncementsController;
use App\Http\Controllers\Web\Landlord\TenantDataToolsController;
use App\Http\Controllers\Web\Landlord\TenantFailedJobsController;
use App\Http\Controllers\Web\Landlord\TenantFeatureFlagsController;
use App\Http\Controllers\Web\Landlord\TenantFixUpsController;
use App\Http\Controllers\Web\Landlord\TenantHealthController;
use App\Http\Controllers\Web\Landlord\TenantPhoneNumbersController;
use App\Http\Controllers\Web\Landlord\TenantRolesAndPermissionsController;
use App\Http\Controllers\Web\Landlord\TenantsController;
use App\Http\Controllers\Web\Landlord\TenantStorageController;
use App\Http\Controllers\Web\Landlord\TenantUserAdminController;
use App\Http\Controllers\Web\Landlord\UserGuideController;
use App\Http\Controllers\Web\Landlord\UssdCodesController;
use App\Support\UserGuide;
use Illuminate\Support\Facades\Route;

foreach (config('tenancy.central_domains') as $domain) {
    Route::domain($domain)->group(static function () {
        Route::prefix('auth/sso')->name('sso.')->group(static function () {
            Route::get('redirect', [SsoController::class, 'redirect'])->name('redirect');
            Route::get('callback', [SsoController::class, 'callback'])->name('callback');
            Route::post('backchannel-logout', BackchannelLogoutController::class)->name('backchannel-logout');
        });
    });

    Route::domain($domain)->name('landlord.')->group(static function () {
        Route::get('/', [HomeController::class, 'index'])->name('home');
        Route::get('docs/videos', [UserGuideController::class, 'videos'])->name('docs.videos');
        Route::get('docs/videos/posters/{file}', [UserGuideController::class, 'poster'])
            ->where('file', UserGuide::POSTER_PATTERN)->name('docs.poster');
        Route::get('docs/images/{file}', [UserGuideController::class, 'image'])
            ->where('file', UserGuide::IMAGE_PATTERN)->name('docs.image');
        Route::get('docs/{slug?}', [UserGuideController::class, 'show'])
            ->where('slug', '[a-z0-9-]+')->name('docs');

        Route::get('health/heartbeat', PlatformHeartbeatController::class)->name('heartbeat')->middleware('throttle:60,1');

        // Self-service sign-up is paused while new organizations are onboarded by hand.
        Route::get('register', RegisterHaltedController::class)->name('register')->middleware('inertia');

        Route::post('locale', [LocaleController::class, 'update'])->name('locale.update');

        Route::get('landlord/sys-admin/login', [LoginController::class, 'create'])->name('login')->middleware('inertia');
        Route::post('landlord/sys-admin/login', [LoginController::class, 'store'])->name('do-login')->middleware('throttle:5,1');

        // The code step of a password sign-in with two-step verification on
        Route::get('landlord/sys-admin/login/two-step', [MfaChallengeController::class, 'show'])->name('mfa.challenge')->middleware('inertia');
        Route::post('landlord/sys-admin/login/two-step', [MfaChallengeController::class, 'verify'])->middleware('throttle:5,1')->name('mfa.challenge.verify');
        Route::post('landlord/sys-admin/login/two-step/cancel', [MfaChallengeController::class, 'cancel'])->name('mfa.challenge.cancel');

        Route::middleware(['auth:landlord', 'mfa.landlord'])->group(static function () {
            Route::post('landlord/sys-admin/logout', [LoginController::class, 'logout'])->name('logout');
            Route::post('landlord/sys-admin/logout/everywhere', [LoginController::class, 'logoutEverywhere'])->name('logout.everywhere');
            Route::get('landlord/sys-admin/session/keep-alive', static fn() => response()->noContent())->name('session.keep-alive');

            // The signed-in sys-admin's own two-step verification
            Route::get('landlord/sys-admin/account/two-step', [MfaSettingsController::class, 'show'])->name('mfa.show')->middleware('inertia');
            Route::post('landlord/sys-admin/account/two-step', [MfaSettingsController::class, 'confirm'])->middleware('throttle:10,1')->name('mfa.confirm');
            Route::get('landlord/sys-admin/account/two-step/recovery-codes', [MfaSettingsController::class, 'recoveryCodes'])->name('mfa.recovery-codes')->middleware('inertia');
            Route::post('landlord/sys-admin/account/two-step/recovery-codes', [MfaSettingsController::class, 'regenerate'])->middleware('throttle:10,1')->name('mfa.regenerate');
            Route::delete('landlord/sys-admin/account/two-step', [MfaSettingsController::class, 'disable'])->middleware('throttle:10,1')->name('mfa.disable');

            Route::get('landlord/sys-admin/overview', [PlatformOverviewController::class, 'index'])->name('overview.index')->middleware('inertia');
            Route::post('landlord/sys-admin/overview/refresh', [PlatformOverviewController::class, 'refresh'])->name('overview.refresh')->middleware('throttle:6,1');

            Route::get('landlord/sys-admin/tenants', [TenantsController::class, 'index'])->name('tenants.index')->middleware('inertia');
            Route::get('landlord/sys-admin/tenants/create', [TenantsController::class, 'create'])->name('tenants.create')->middleware('inertia');
            Route::post('landlord/sys-admin/tenants', [TenantsController::class, 'store'])->name('tenants.store');
            Route::get('landlord/sys-admin/tenants/{tenant}/edit', [TenantsController::class, 'edit'])->name('tenants.edit')->middleware('inertia');
            Route::put('landlord/sys-admin/tenants/{tenant}', [TenantsController::class, 'update'])->name('tenants.update');
            Route::post('landlord/sys-admin/tenants/{tenant}/suspend', [TenantsController::class, 'suspend'])->name('tenants.suspend');
            Route::post('landlord/sys-admin/tenants/{tenant}/unsuspend', [TenantsController::class, 'unsuspend'])->name('tenants.unsuspend');
            Route::post('landlord/sys-admin/tenants/{tenant}/reset', [TenantsController::class, 'reset'])->name('tenants.reset');
            Route::delete('landlord/sys-admin/tenants/{tenant}', [TenantsController::class, 'destroy'])->name('tenants.destroy');

            Route::get('landlord/sys-admin/tenants/{tenant}/data-tools', [TenantDataToolsController::class, 'index'])->name('tenants.data-tools.index')->middleware('inertia');
            Route::post('landlord/sys-admin/tenants/{tenant}/data-tools/{tool}/preview', [TenantDataToolsController::class, 'preview'])->name('tenants.data-tools.preview');
            Route::post('landlord/sys-admin/tenants/{tenant}/data-tools/{tool}', [TenantDataToolsController::class, 'run'])->name('tenants.data-tools.run')->middleware('throttle:6,1');

            Route::get('landlord/sys-admin/tenants/{tenant}/data-tools/runs/{auditLog}/download', [TenantDataToolsController::class, 'download'])->name('tenants.data-tools.download');

            Route::get('landlord/sys-admin/tenants/{tenant}/fix-ups', [TenantFixUpsController::class, 'index'])->name('tenants.fix-ups.index')->middleware('inertia');
            Route::post('landlord/sys-admin/tenants/{tenant}/fix-ups/{fixUp}', [TenantFixUpsController::class, 'run'])->name('tenants.fix-ups.run')->middleware('throttle:10,1');

            Route::get('landlord/sys-admin/tenants/{tenant}/phone-numbers', [TenantPhoneNumbersController::class, 'index'])->name('tenants.phone-numbers.index')->middleware('inertia');
            Route::put('landlord/sys-admin/tenants/{tenant}/phone-numbers', [TenantPhoneNumbersController::class, 'update'])->name('tenants.phone-numbers.update')->middleware('throttle:10,1');

            Route::get('landlord/sys-admin/tenants/{tenant}/health', [TenantHealthController::class, 'index'])->name('tenants.health.index')->middleware('inertia');

            Route::get('landlord/sys-admin/tenants/{tenant}/failed-jobs', [TenantFailedJobsController::class, 'index'])->name('tenants.failed-jobs.index')->middleware('inertia');
            Route::post('landlord/sys-admin/tenants/{tenant}/failed-jobs/{scope}/{uuid}/retry', [TenantFailedJobsController::class, 'retry'])->name('tenants.failed-jobs.retry');
            Route::delete('landlord/sys-admin/tenants/{tenant}/failed-jobs/{scope}/{uuid}', [TenantFailedJobsController::class, 'discard'])->name('tenants.failed-jobs.discard');

            Route::get('landlord/sys-admin/tenants/{tenant}/storage', [TenantStorageController::class, 'index'])->name('tenants.storage.index')->middleware('inertia');
            Route::post('landlord/sys-admin/tenants/{tenant}/storage/cleanup', [TenantStorageController::class, 'cleanup'])->name('tenants.storage.cleanup')->middleware('throttle:6,1');

            Route::get('landlord/sys-admin/tenants/{tenant}/user-admin', [TenantUserAdminController::class, 'index'])->name('tenants.user-admin.index')->middleware('inertia');
            Route::post('landlord/sys-admin/tenants/{tenant}/user-admin/{userId}/force-logout', [TenantUserAdminController::class, 'forceLogout'])->name('tenants.user-admin.force-logout');
            Route::post('landlord/sys-admin/tenants/{tenant}/user-admin/{userId}/resend-invite', [TenantUserAdminController::class, 'resendInvite'])->name('tenants.user-admin.resend-invite');
            Route::post('landlord/sys-admin/tenants/{tenant}/user-admin/{userId}/unlock', [TenantUserAdminController::class, 'unlock'])->name('tenants.user-admin.unlock');
            Route::post('landlord/sys-admin/tenants/{tenant}/user-admin/{userId}/reset-two-step', [TenantUserAdminController::class, 'resetTwoStep'])->name('tenants.user-admin.reset-two-step');

            Route::get('landlord/sys-admin/tenants/{tenant}/announcements', [TenantAnnouncementsController::class, 'edit'])->name('tenants.announcements.edit')->middleware('inertia');
            Route::put('landlord/sys-admin/tenants/{tenant}/announcements', [TenantAnnouncementsController::class, 'update'])->name('tenants.announcements.update');

            Route::get('landlord/sys-admin/documentation', [DocumentationController::class, 'index'])->name('documentation');

            Route::get('landlord/sys-admin/tenants/{tenant}/select-user', [TenantsController::class, 'selectUser'])->name('tenants.select-user')->middleware('inertia');
            Route::get('landlord/sys-admin/tenants/{tenant}/users', [TenantsController::class, 'users'])->name('tenants.users');
            Route::post('landlord/sys-admin/impersonate/{tenant}', [TenantsController::class, 'impersonate'])->name('impersonate');

            Route::get('landlord/sys-admin/permissions', [PermissionsController::class, 'index'])->name('permissions.index')->middleware('inertia');

            Route::get('landlord/sys-admin/feature-flags', [TenantFeatureFlagsController::class, 'overview'])->name('feature-flags.index')->middleware('inertia');
            Route::get('landlord/sys-admin/tenants/{tenant}/feature-flags', [TenantFeatureFlagsController::class, 'index'])->name('tenants.feature-flags.index')->middleware('inertia');
            Route::put('landlord/sys-admin/tenants/{tenant}/feature-flags', [TenantFeatureFlagsController::class, 'update'])->name('tenants.feature-flags.update');
            Route::put('landlord/sys-admin/tenants/{tenant}/billing-managed', [TenantFeatureFlagsController::class, 'updateBillingManaged'])->name('tenants.billing-managed.update');
            Route::post('landlord/sys-admin/feature-flags/bulk', [TenantFeatureFlagsController::class, 'bulkUpdate'])->name('feature-flags.bulk-update');

            // Flow Ledger's own shared USSD codes
            Route::get('landlord/sys-admin/ussd-codes', [UssdCodesController::class, 'index'])->name('ussd-codes.index')->middleware('inertia');
            Route::post('landlord/sys-admin/ussd-codes', [UssdCodesController::class, 'store'])->name('ussd-codes.store')->middleware('throttle:10,1');
            Route::put('landlord/sys-admin/ussd-codes/{code}', [UssdCodesController::class, 'update'])->name('ussd-codes.update')->middleware('throttle:30,1');
            Route::post('landlord/sys-admin/ussd-codes/{code}/url', [UssdCodesController::class, 'replaceUrl'])->name('ussd-codes.url')->middleware('throttle:10,1');

            // Roles & Permissions
            Route::get('landlord/sys-admin/tenants/{tenant}/roles', [TenantRolesAndPermissionsController::class, 'roles'])
                ->name('tenants.roles.index')->middleware('inertia');
            Route::get('landlord/sys-admin/tenants/{tenant}/roles/{role}/permissions', [TenantRolesAndPermissionsController::class, 'editRolePermissions'])
                ->name('tenants.roles.permissions.edit')->middleware('inertia');
            Route::put('landlord/sys-admin/tenants/{tenant}/roles/{role}/permissions', [TenantRolesAndPermissionsController::class, 'updateRolePermissions'])
                ->name('tenants.roles.permissions.update');

            Route::get('landlord/sys-admin/tenants/{tenant}/users-permissions', [TenantRolesAndPermissionsController::class, 'users'])
                ->name('tenants.users-permissions.index')->middleware('inertia');
            Route::get('landlord/sys-admin/tenants/{tenant}/users/{user}/roles', [TenantRolesAndPermissionsController::class, 'editUserRoles'])
                ->name('tenants.users.roles.edit')->middleware('inertia');
            Route::put('landlord/sys-admin/tenants/{tenant}/users/{user}/roles', [TenantRolesAndPermissionsController::class, 'updateUserRoles'])
                ->name('tenants.users.roles.update');
            Route::get('landlord/sys-admin/tenants/{tenant}/users/{user}/permissions', [TenantRolesAndPermissionsController::class, 'editUserPermissions'])
                ->name('tenants.users.permissions.edit')->middleware('inertia');
            Route::put('landlord/sys-admin/tenants/{tenant}/users/{user}/permissions', [TenantRolesAndPermissionsController::class, 'updateUserPermissions'])
                ->name('tenants.users.permissions.update');
        });
    });
}

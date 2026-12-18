<?php

declare(strict_types=1);

use App\Console\Commands\CheckBackups;
use App\Console\Commands\CheckHeartbeat;
use App\Console\Commands\PullBillingEntitlements;
use App\Console\Commands\ReconcileLedgerPostings;
use App\Console\Commands\RecordHeartbeat;
use App\Console\Commands\RecoverLedgerPostings;
use App\Console\Commands\RefreshTenantHealth;
use App\Console\Commands\ReportBillingCounts;
use App\Console\Commands\RunBackups;
use App\Console\Commands\SendRetirementReminders;
use App\Console\Commands\SyncLedgerPostings;
use App\Models\Landlord\UssdSessionLog;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Sentry\Laravel\Integration;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
        then: static function (): void {
            Illuminate\Support\Facades\Route::middleware('api')->group(base_path('routes/webhooks.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // nginx never sets X-Forwarded-Host, so it's excluded here: trusting it would let a
        // client spoof Request::getHost(), which both URL generation and
        // InitializeTenancyByDomain rely on to resolve the tenant.
        // Which proxies are trusted comes from config/trustedproxy.php (TRUSTED_PROXIES).
        $middleware->trustProxies(
            headers: Request::HEADER_X_FORWARDED_FOR
                | Request::HEADER_X_FORWARDED_PORT
                | Request::HEADER_X_FORWARDED_PROTO,
        );
        $middleware->redirectGuestsTo(static fn(Request $request): string => $request->routeIs('landlord.*')
            ? route('landlord.login')
            : route('login'));
        $middleware->validateCsrfTokens(except: [
            'auth/sso/backchannel-logout',
        ]);
        $middleware->web(append: [
            App\Http\Middleware\SetLocale::class,
            App\Http\Middleware\AddSecurityHeaders::class,
            App\Http\Middleware\HandleInertiaRequests::class,
        ]);
        $middleware->api(append: [
            App\Http\Middleware\AddSecurityHeaders::class,
        ]);
        $middleware->alias([
            // Marks a route whose page is React (Inertia); see HandleInertiaRequests::handle()
            App\Http\Middleware\InertiaPage::ALIAS => App\Http\Middleware\InertiaPage::class,
            App\Http\Middleware\ResolveUssdChannel::ALIAS => App\Http\Middleware\ResolveUssdChannel::class,
            App\Http\Middleware\VerifyBillingSignature::ALIAS => App\Http\Middleware\VerifyBillingSignature::class,
            App\Http\Middleware\EnsureTenantIsWritable::ALIAS => App\Http\Middleware\EnsureTenantIsWritable::class,
            'tenant.active' => App\Http\Middleware\EnsureTenantIsActive::class,
            'tenant.maintenance' => App\Http\Middleware\EnsureTenantIsNotInMaintenance::class,
            'check.force.logout' => App\Http\Middleware\CheckForceLogout::class,
            'mfa.landlord' => App\Http\Middleware\RequireLandlordMfa::class,
            'mfa.tenant' => App\Http\Middleware\RequireTenantMfa::class,
        ]);
    })
    ->withSchedule(function (Schedule $schedule): void {
        $schedule->command(SendRetirementReminders::class)->dailyAt('08:00');
        $schedule->command(RunBackups::class)->everySixHours()->withoutOverlapping(120);
        $schedule->command(CheckBackups::class)->hourly();
        $schedule->command(RefreshTenantHealth::class)->everyTenMinutes()->withoutOverlapping(30);
        $schedule->command(RecordHeartbeat::class)->everyMinute();
        $schedule->command(CheckHeartbeat::class)->everyFiveMinutes();
        $schedule->command(RecoverLedgerPostings::class)->everyMinute()->withoutOverlapping(10);
        $schedule->command(SyncLedgerPostings::class)->everyFiveMinutes()->withoutOverlapping(30);
        $schedule->call(static fn() => UssdSessionLog::markDropped())->name('ussd:mark-dropped')->everyTenMinutes();
        $schedule->command(ReconcileLedgerPostings::class)->dailyAt('02:30')->withoutOverlapping(60);
        // Both do nothing while BILLING_ENABLED is off.
        $schedule->command(PullBillingEntitlements::class)->dailyAt('03:15')->withoutOverlapping(60);
        $schedule->command(ReportBillingCounts::class)->dailyAt('03:45')->withoutOverlapping(60);
    })
    ->withExceptions(static function (Exceptions $exceptions): void {
        Integration::handles($exceptions);

        // A USSD PIN must not be kept in the session after a failed validation, as passwords aren't.
        $exceptions->dontFlash(['pin', 'pin_confirmation']);

        $exceptions->dontReport([
            Stancl\Tenancy\Exceptions\TenantCouldNotBeIdentifiedOnDomainException::class,
        ]);
    })->create();

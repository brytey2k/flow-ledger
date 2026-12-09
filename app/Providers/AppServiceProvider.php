<?php

declare(strict_types=1);

namespace App\Providers;

use App\Auth\IamJwtGuard;
use App\Events\CashbookBalanceChanged;
use App\Interfaces\SessionInvalidatorInterface;
use App\Listeners\CheckCashBalanceThreshold;
use App\Models\Tenant\CashBalanceThreshold;
use App\Models\Tenant\Cashbook;
use App\Models\Tenant\PaymentRequest;
use App\Models\Tenant\RetirementRequest;
use App\Models\Tenant\WorkflowInstanceStage;
use App\Repositories\UserRepository;
use App\Services\DashboardCacheService;
use App\Services\SessionInvalidatorService;
use App\Services\SsoClientService;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(SessionInvalidatorInterface::class, SessionInvalidatorService::class);

        // Writes the page prop types for React; the package is a dev dependency, so production does without it.
        if (class_exists(\Spatie\LaravelTypeScriptTransformer\TypeScriptTransformerApplicationServiceProvider::class)) {
            $this->app->register(TypeScriptTransformerServiceProvider::class);
        }
    }

    public function boot(): void
    {
        Password::defaults(static fn(): Password => app()->isProduction()
            ? Password::min(12)->letters()->mixedCase()->numbers()->symbols()->uncompromised()
            : Password::min(12)->letters()->mixedCase()->numbers()->symbols());

        Event::listen(CashbookBalanceChanged::class, CheckCashBalanceThreshold::class);

        $invalidateDashboardCache = function (mixed $model = null): void {
            app(DashboardCacheService::class)->invalidateForCurrentTenant();
        };

        PaymentRequest::saved($invalidateDashboardCache);
        PaymentRequest::deleted($invalidateDashboardCache);
        RetirementRequest::saved($invalidateDashboardCache);
        RetirementRequest::deleted($invalidateDashboardCache);
        WorkflowInstanceStage::saved($invalidateDashboardCache);
        WorkflowInstanceStage::deleted($invalidateDashboardCache);
        Cashbook::saved($invalidateDashboardCache);
        Cashbook::deleted($invalidateDashboardCache);
        CashBalanceThreshold::saved($invalidateDashboardCache);
        CashBalanceThreshold::deleted($invalidateDashboardCache);

        Auth::extend('iam_jwt', fn(Application $app, string $name, array $config) => new IamJwtGuard(
            Auth::createUserProvider(is_string($config['provider'] ?? null) ? $config['provider'] : null),
            $app->make(Request::class),
            $app->make(SsoClientService::class),
            $app->make(UserRepository::class),
        ));
    }
}

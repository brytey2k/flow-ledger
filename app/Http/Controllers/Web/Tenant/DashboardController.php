<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Inertia\Data\Tenant\DashboardProps;
use App\Models\Tenant\User;
use App\Services\DashboardAnalyticsService;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\CurrentUser;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardAnalyticsService $dashboardAnalyticsService,
    ) {}

    public function index(#[CurrentUser] User $user): Response
    {
        return Inertia::render('Tenant/Dashboard/Index', DashboardProps::fromPayload(
            $this->dashboardAnalyticsService->payloadForUser($user),
            CarbonImmutable::now(),
        ));
    }
}

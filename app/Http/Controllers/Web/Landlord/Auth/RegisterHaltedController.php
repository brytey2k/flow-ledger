<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Landlord\Auth;

use App\Http\Controllers\Controller;
use App\Http\Inertia\Data\Auth\RegisterHaltedProps;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Self-service sign-up is paused while new organizations are onboarded by hand. The props are built per request, not
 * while the routes load: building them reads laravel-data's cached config, which would need the database before any
 * Artisan command could run.
 */
class RegisterHaltedController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('Auth/Landlord/RegisterHalted', new RegisterHaltedProps(
            orgUrl: config()->string('app.org_url'),
        ));
    }
}

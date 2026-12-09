<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Marks a route whose page is an Inertia (React) page: `->middleware('inertia')`.
 *
 * It does nothing itself. HandleInertiaRequests reads it: an Inertia visit to a route without it is a visit to a page
 * that is still Blade, so it is sent straight to a full page load instead of rendering the Blade page only to throw it
 * away. Once every page is React, the marker and that check go.
 */
final class InertiaPage
{
    public const string ALIAS = 'inertia';

    /**
     * @param Request $request
     * @param Closure(Request): Response $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }
}

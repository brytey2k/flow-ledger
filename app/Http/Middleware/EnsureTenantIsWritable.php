<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\Tenant;
use App\Services\BillingEntitlementService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps a tenant read-only while Eazi billing has it suspended or cancelled: people may still sign in, look and export
 * (every GET), but nothing that adds or changes records goes through. Signing out and a person's own sign-in security
 * (two-step verification, password, USSD PIN) stay open.
 */
final class EnsureTenantIsWritable
{
    public const string ALIAS = 'tenant.writable';

    /** @var list<string> routes that change only the signed-in person's own session or sign-in security */
    private const array ALWAYS_OPEN = [
        'logout',
        'logout.everywhere',
        'exit-impersonation',
        'mfa.confirm',
        'mfa.regenerate',
        'mfa.disable',
        'ussd.store',
        'ussd.destroy',
        'password.change.update',
        'api.logout',
    ];

    public function __construct(private readonly BillingEntitlementService $billing) {}

    /**
     * @param Request $request
     * @param Closure(Request): Response $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $tenant = tenant();

        if ($request->isMethodSafe()
            || in_array($request->route()?->getName(), self::ALWAYS_OPEN, true)
            || ! $tenant instanceof Tenant
            || ! $this->billing->isReadOnly($tenant)) {
            return $next($request);
        }

        $message = __('billing.read_only.refused');

        if ($request->expectsJson()) {
            return response()->json(['message' => $message], Response::HTTP_FORBIDDEN);
        }

        return back()->with('error', $message);
    }
}

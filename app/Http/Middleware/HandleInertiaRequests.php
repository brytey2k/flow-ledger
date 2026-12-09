<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Enums\Tenant\PermissionKey;
use App\Http\Inertia\ShellProps;
use App\Interfaces\FeatureFlagServiceInterface;
use App\Models\Landlord\User as LandlordUser;
use App\Models\Tenant;
use App\Models\Tenant\User as TenantUser;
use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Middleware;
use Override;
use Symfony\Component\HttpFoundation\Response;

/**
 * Shares the data every Inertia page needs and keeps Inertia visits working next to the Blade pages.
 *
 * @phpstan-type FlashMessage array{type: 'success'|'error'|'warning'|'info', title: string|null, messages: list<string>}
 */
class HandleInertiaRequests extends Middleware
{
    /**
     * Session keys the Blade flash partial shows, mapped to the alert type they show as.
     * `status` is Laravel's own key (password resets and the like).
     *
     * @var array<string, 'success'|'error'|'warning'|'info'>
     */
    private const array FLASH_KEYS = [
        'success' => 'success',
        'error' => 'error',
        'warning' => 'warning',
        'info' => 'info',
        'status' => 'success',
    ];

    /**
     * The flag each language shows in the language menu, from public/assets/media/flags.
     *
     * @var array<string, string>
     */
    private const array LOCALE_FLAGS = [
        'en' => 'united-states.svg',
        'fr' => 'france.svg',
    ];

    /**
     * The root template that's loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /** @var array<string, bool>|null The tenant's feature flags, read once per request. */
    private array|null $features = null;

    public function __construct(private readonly FeatureFlagServiceInterface $featureFlags) {}

    /**
     * Runs Inertia's middleware, sending the Inertia visits that cannot get an Inertia page to a full page load.
     *
     * An Inertia visit is an XHR that expects a page as JSON. While the app is part Blade, part React, a visit can be to
     * a page that is still Blade (or a file download), which Inertia would show in an error dialog. And a redirect to
     * another host (IAM sign-in, a payment provider, the central domain) fails as a cross-origin XHR. Each becomes a
     * 409 with X-Inertia-Location, which makes the browser load the URL itself.
     *
     * A visit to a route not marked `inertia` (InertiaPage) is sent on before its controller runs, so the Blade page
     * is not rendered twice and a GET with side effects (a download log, a "seen" mark) does not run twice.
     *
     * @param Closure(Request): Response $next
     */
    #[Override]
    public function handle(Request $request, Closure $next): Response
    {
        if ($this->isVisitToBladeRoute($request)) {
            return $this->toFullPageLoad($request);
        }

        $response = parent::handle($request, $next);

        if (! $request->header('X-Inertia')) {
            return $response;
        }

        if ($response instanceof RedirectResponse) {
            return $this->isExternal($request, $response->getTargetUrl())
                ? Inertia::location($response->getTargetUrl())
                : $response;
        }

        if ($this->isNonInertiaPage($request, $response)) {
            return $this->toFullPageLoad($request);
        }

        return $response;
    }

    /**
     * Define the props that are shared by default.
     *
     * Every value is a closure, so it is worked out when a page renders, after the route's own middleware has
     * initialized tenancy and picked the auth guard.
     *
     * @return array<string, mixed>
     */
    #[Override]
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            // The timezone dates are shown in, as Carbon formats them on the server.
            'app' => static fn(): array => ['name' => config()->string('app.name'), 'timezone' => config()->string('app.timezone')],
            'locale' => static fn(): array => self::locale(),
            'tenant' => static fn(): array|null => self::tenant(),
            'auth' => static fn(): array => self::auth(),
            'features' => fn(): array => $this->features(),
            // Resolved here rather than injected: building the menus is only needed when a page renders.
            'shell' => static fn(): array|null => app(ShellProps::class)->for($request, Auth::user()),
            'flash' => static fn(): array => self::flash($request),
            'impersonating' => static fn(): bool => $request->hasSession() && $request->session()->get('impersonated') === true,
        ];
    }

    /**
     * The language the page is in and the ones the language menu offers (config/locales.php).
     *
     * @return array{code: string, direction: 'ltr'|'rtl', htmlLang: string, available: list<array{code: string, label: string, flag: string}>}
     */
    private static function locale(): array
    {
        /** @var array<string, array{native_label?: string, rtl?: bool}> $supported */
        $supported = config()->array('locales.supported', []);
        $code = app()->getLocale();
        $available = [];

        foreach ($supported as $localeCode => $locale) {
            $available[] = [
                'code' => $localeCode,
                'label' => $locale['native_label'] ?? $localeCode,
                'flag' => asset('assets/media/flags/' . (self::LOCALE_FLAGS[$localeCode] ?? 'united-nations.svg')),
            ];
        }

        return [
            'code' => $code,
            'direction' => ($supported[$code]['rtl'] ?? false) ? 'rtl' : 'ltr',
            'htmlLang' => str_replace('_', '-', $code),
            'available' => $available,
        ];
    }

    /**
     * @return array{id: string, name: string}|null
     */
    private static function tenant(): array|null
    {
        $tenant = tenancy()->initialized ? tenant() : null;

        if (! $tenant instanceof Tenant) {
            return null;
        }

        return [
            'id' => self::text($tenant->getTenantKey()),
            'name' => self::text($tenant->getAttribute('name'), config()->string('app.name')),
        ];
    }

    /**
     * Who is signed in on the guard the route authenticated with (the `auth:` middleware makes it the default guard),
     * and which tenant permissions a staff user holds.
     *
     * `can` only decides what the page shows: the server still checks every request.
     *
     * @return array{guard: string, user: array{id: int|string, name: string, email: string|null}|null, can: array<string, bool>}
     */
    private static function auth(): array
    {
        $guard = Auth::getDefaultDriver();
        $user = Auth::guard($guard)->user();

        return [
            'guard' => $guard,
            'user' => $user === null ? null : self::userSummary($user),
            'can' => $user instanceof TenantUser ? self::tenantPermissions($user) : [],
        ];
    }

    /**
     * @param Authenticatable $user
     *
     * @return array{id: int|string, name: string, email: string|null}
     */
    private static function userSummary(Authenticatable $user): array
    {
        $id = $user->getAuthIdentifier();
        $id = is_int($id) ? $id : self::text($id);

        return match (true) {
            $user instanceof TenantUser => [
                'id' => $id,
                'name' => trim($user->first_name . ' ' . $user->last_name),
                'email' => $user->email,
            ],
            $user instanceof LandlordUser => [
                'id' => $id,
                'name' => $user->name,
                'email' => $user->email,
            ],
            default => ['id' => $id, 'name' => '', 'email' => null],
        };
    }

    /**
     * Every tenant permission, keyed by the enum case name in camelCase (`accessMembers`), so React can read
     * `can.accessMembers`. Goes through the Gate, like `@can`, so it sees the same answer the server acts on.
     *
     * @param TenantUser $user
     *
     * @return array<string, bool>
     */
    private static function tenantPermissions(TenantUser $user): array
    {
        $can = [];

        foreach (PermissionKey::cases() as $permission) {
            $can[lcfirst($permission->name)] = $user->can($permission->value);
        }

        return $can;
    }

    /**
     * The tenant's feature flags, keyed by flag (`multiCurrency`). Empty outside a tenant.
     *
     * @return array<string, bool>
     */
    private function features(): array
    {
        $tenant = tenancy()->initialized ? tenant() : null;

        return $this->features ??= $tenant instanceof Tenant ? $this->featureFlags->getAll($tenant) : [];
    }

    /**
     * The flash messages the Blade flash partial showed, as one list. Validation errors are not here: Inertia shares
     * them as `errors`.
     *
     * @param Request $request
     *
     * @return list<FlashMessage>
     */
    private static function flash(Request $request): array
    {
        if (! $request->hasSession()) {
            return [];
        }

        $session = $request->session();
        $messages = [];

        // A structured payload: ['type' => 'info', 'title' => '...', 'message' => '...' or [...]]
        $structured = $session->get('flash');
        if (is_array($structured) && ($structured['message'] ?? false)) {
            $type = self::FLASH_KEYS[self::text($structured['type'] ?? null, 'info')] ?? 'info';
            $messages[] = [
                'type' => $type,
                'title' => isset($structured['title']) ? self::text($structured['title']) : null,
                'messages' => self::lines($structured['message']),
            ];
        }

        foreach (self::FLASH_KEYS as $key => $type) {
            $value = $session->get($key);
            if ($value) {
                $messages[] = ['type' => $type, 'title' => null, 'messages' => self::lines($value)];
            }
        }

        return $messages;
    }

    /**
     * @param mixed $value
     *
     * @return list<string>
     */
    private static function lines(mixed $value): array
    {
        $values = is_array($value) ? array_values($value) : [$value];

        return array_map(static fn(mixed $line): string => self::text($line), $values);
    }

    /**
     * A session or model value as text: scalars as they read, anything else (null, arrays, objects) as the default.
     *
     * @param mixed $value
     * @param string $default
     */
    private static function text(mixed $value, string $default = ''): string
    {
        return is_scalar($value) && $value !== '' ? (string) $value : $default;
    }

    private function isExternal(Request $request, string $url): bool
    {
        $host = parse_url($url, PHP_URL_HOST);

        return is_string($host) && strcasecmp($host, $request->getHost()) !== 0;
    }

    /**
     * A GET visit answered with something other than an Inertia page or a redirect: a Blade page, an error page or a
     * download. Prefetches are left alone, so hovering a link never turns into a page load.
     *
     * @param Request $request
     * @param Response $response
     */
    /**
     * A page visit to a route that is not marked as an Inertia page.
     */
    private function isVisitToBladeRoute(Request $request): bool
    {
        $route = $request->route();

        return $request->header('X-Inertia') !== null
            && $this->isPageVisit($request)
            && $route instanceof Route
            && ! in_array(InertiaPage::ALIAS, $route->gatherMiddleware(), true);
    }

    /**
     * Has the browser load the requested URL itself.
     *
     * @param Request $request
     */
    private function toFullPageLoad(Request $request): Response
    {
        // This request aged the session's flash messages (it ended without showing them); keep them for the full page
        // load that shows them.
        if ($request->hasSession()) {
            $request->session()->reflash();
        }

        return Inertia::location($request->fullUrl());
    }

    /**
     * A visit that shows a page: a GET, but not a prefetch, which must not navigate.
     *
     * @param Request $request
     */
    private function isPageVisit(Request $request): bool
    {
        return $request->isMethod('GET') && $request->header('Purpose') !== 'prefetch';
    }

    private function isNonInertiaPage(Request $request, Response $response): bool
    {
        return $this->isPageVisit($request)
            && ! $response->headers->has('X-Inertia')
            && ! $response->headers->has('X-Inertia-Location')
            && ! $response->isRedirection();
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Inertia;

use App\Models\Landlord\User as LandlordUser;
use App\Models\Tenant;
use App\Models\Tenant\User as TenantUser;
use App\Navigation\LandlordSidebarMenu;
use App\Navigation\NavSection;
use App\Navigation\TenantSidebarMenu;
use App\Services\TenantAnnouncementService;
use App\Support\Auth\IdpSignIn;
use App\Support\TenantBranding;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\Request;

/**
 * What the React app layout (sidebar, header, footer, session timeout) needs: the same menu, logos and links the
 * Blade layouts drew.
 *
 * @phpstan-import-type Logos from TenantBranding
 *
 * @phpstan-type Shell array{
 *     area: 'tenant'|'landlord',
 *     homeUrl: string,
 *     menu: list<NavSection>,
 *     logos: Logos,
 *     mobileIcons: array{light: string, dark: string},
 *     docsUrl: string,
 *     org: array{name: string, url: string},
 *     signedInWithIdp: bool,
 *     announcement: array{message: string, level: 'info'|'warning'}|null,
 *     session: array{lifetimeSeconds: int, warnSeconds: int, keepAliveUrl: string, loginUrl: string, logoutUrl: string},
 * }
 */
final readonly class ShellProps
{
    public function __construct(
        private TenantSidebarMenu $tenantMenu,
        private LandlordSidebarMenu $landlordMenu,
        private TenantBranding $branding,
        private TenantAnnouncementService $announcements,
    ) {}

    /**
     * The shell for a tenant's staff or the landlord area; null for guests, whose pages have layouts of their own.
     *
     * @param Request $request
     * @param Authenticatable|null $user
     *
     * @return Shell|null
     */
    public function for(Request $request, Authenticatable|null $user): array|null
    {
        return match (true) {
            $user instanceof TenantUser && tenancy()->initialized => [
                'area' => 'tenant',
                'homeUrl' => route('dashboard'),
                'menu' => $this->tenantMenu->for($user),
                'logos' => $this->branding->logos(),
                ...$this->common($request),
                'announcement' => $this->announcement(),
                'session' => $this->session(route('session.keep-alive'), route('login'), route('logout')),
            ],
            $user instanceof LandlordUser => [
                'area' => 'landlord',
                'homeUrl' => route('landlord.tenants.index'),
                'menu' => $this->landlordMenu->build(),
                'logos' => TenantBranding::flowLedger(),
                ...$this->common($request),
                'announcement' => null,
                'session' => $this->session(route('landlord.session.keep-alive'), route('landlord.login'), route('landlord.logout')),
            ],
            default => null,
        };
    }

    /**
     * @param Request $request
     *
     * @return array{mobileIcons: array{light: string, dark: string}, docsUrl: string, org: array{name: string, url: string}, signedInWithIdp: bool}
     */
    private function common(Request $request): array
    {
        return [
            'mobileIcons' => TenantBranding::mobileIcons(),
            'docsUrl' => config()->string('app.docs_url'),
            'org' => ['name' => config()->string('app.org_name'), 'url' => config()->string('app.org_url')],
            'signedInWithIdp' => $request->hasSession() && IdpSignIn::isIdpSignIn($request),
        ];
    }

    /**
     * The landlord's announcement to the tenant, shown above every page.
     *
     * @return array{message: string, level: 'info'|'warning'}|null
     */
    private function announcement(): array|null
    {
        $tenant = tenant();
        if (! $tenant instanceof Tenant) {
            return null;
        }

        $announcement = $this->announcements->get($tenant);
        $message = $announcement['announcement_message'];
        if ($message === '') {
            return null;
        }

        return ['message' => $message, 'level' => $announcement['announcement_level'] === 'warning' ? 'warning' : 'info'];
    }

    /**
     * When the session runs out: the warning shows two minutes
     * (at most half the lifetime) before the end.
     *
     * @param string $keepAliveUrl
     * @param string $loginUrl
     * @param string $logoutUrl
     *
     * @return array{lifetimeSeconds: int, warnSeconds: int, keepAliveUrl: string, loginUrl: string, logoutUrl: string}
     */
    private function session(string $keepAliveUrl, string $loginUrl, string $logoutUrl): array
    {
        $lifetimeSeconds = max(60, config()->integer('session.lifetime') * 60);

        return [
            'lifetimeSeconds' => $lifetimeSeconds,
            'warnSeconds' => min(120, intdiv($lifetimeSeconds, 2)),
            'keepAliveUrl' => $keepAliveUrl,
            'loginUrl' => $loginUrl,
            'logoutUrl' => $logoutUrl,
        ];
    }
}

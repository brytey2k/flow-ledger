<?php

declare(strict_types=1);

namespace App\Http\Inertia;

use App\Enums\BillingStatus;
use App\Models\Landlord\User as LandlordUser;
use App\Models\Tenant;
use App\Models\Tenant\Staff;
use App\Models\Tenant\User as TenantUser;
use App\Navigation\LandlordSidebarMenu;
use App\Navigation\NavSection;
use App\Navigation\TenantSidebarMenu;
use App\Services\BillingEntitlementService;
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
 *     billing: array{kind: 'past_due'|'read_only'|'over_limit', message: string, payUrl: string|null}|null,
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
        private BillingEntitlementService $billing,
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
                'billing' => $this->billingNotice($user),
                'session' => $this->session(route('session.keep-alive'), route('login'), route('logout')),
            ],
            $user instanceof LandlordUser => [
                'area' => 'landlord',
                'homeUrl' => route('landlord.tenants.index'),
                'menu' => $this->landlordMenu->build(),
                'logos' => TenantBranding::flowLedger(),
                ...$this->common($request),
                'announcement' => null,
                'billing' => null,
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
     * What Eazi billing needs people to know, while it manages the tenant. On hold (suspended or cancelled) is shown to
     * everyone; past due and passing the staff limit only to administrators, who are the ones who can pay or upgrade.
     *
     * @param TenantUser $user
     *
     * @return array{kind: 'past_due'|'read_only'|'over_limit', message: string, payUrl: string|null}|null
     */
    private function billingNotice(TenantUser $user): array|null
    {
        $tenant = tenant();
        $entitlement = $tenant instanceof Tenant ? $this->billing->managedEntitlement($tenant) : null;

        if ($entitlement === null) {
            return null;
        }

        $isAdmin = $user->hasRole(config()->string('roles.system_admin_name'));
        $payUrl = $isAdmin ? BillingEntitlementService::payUrl() : null;

        if ($entitlement->read_only) {
            return ['kind' => 'read_only', 'message' => __($isAdmin ? 'billing.read_only.admin_notice' : 'billing.read_only.notice'), 'payUrl' => $payUrl];
        }

        if (! $isAdmin) {
            return null;
        }

        if ($entitlement->status === BillingStatus::PastDue) {
            return ['kind' => 'past_due', 'message' => __('billing.past_due'), 'payUrl' => $payUrl];
        }

        $limit = $entitlement->staffLimit();
        $staff = $limit === null ? 0 : Staff::query()->count();

        if ($limit !== null && $staff > $limit) {
            return ['kind' => 'over_limit', 'message' => __('billing.over_limit', ['count' => $staff, 'limit' => $limit]), 'payUrl' => $payUrl];
        }

        return null;
    }

    /**
     * When the session runs out and where the warning's buttons go (see SessionTiming).
     *
     * @param string $keepAliveUrl
     * @param string $loginUrl
     * @param string $logoutUrl
     *
     * @return array{lifetimeSeconds: int, warnSeconds: int, keepAliveUrl: string, loginUrl: string, logoutUrl: string}
     */
    private function session(string $keepAliveUrl, string $loginUrl, string $logoutUrl): array
    {
        $timing = SessionTiming::fromLifetimeMinutes(config()->integer('session.lifetime'));

        return [
            'lifetimeSeconds' => $timing->lifetimeSeconds,
            'warnSeconds' => $timing->warnSeconds,
            'keepAliveUrl' => $keepAliveUrl,
            'loginUrl' => $loginUrl,
            'logoutUrl' => $logoutUrl,
        ];
    }
}

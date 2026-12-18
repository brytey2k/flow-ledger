import type { NavIconName } from '@/generated/nav-icons';
import type { TenantPermission } from '@/generated/permissions';

/**
 * The props every page gets, shared by App\Http\Middleware\HandleInertiaRequests::share().
 */
export interface SharedProps {
    [key: string]: unknown;
    app: { name: string; timezone: string };
    locale: {
        code: string;
        direction: 'ltr' | 'rtl';
        htmlLang: string;
        available: { code: string; label: string; flag: string }[];
    };
    /** The tenant the request is for; null on the central (landlord) domain. */
    tenant: { id: string; name: string } | null;
    auth: {
        /** The guard the route authenticated with: `web` (tenant staff) or `landlord`. */
        guard: string;
        user: { id: number | string; name: string; email: string | null } | null;
        /** The user's tenant permissions. Only decides what a page shows: the server checks every request. */
        can: Partial<Record<TenantPermission, boolean>>;
    };
    /** The tenant's feature flags, e.g. `multiCurrency`. Empty on the central domain. */
    features: Record<string, boolean>;
    flash: FlashMessage[];
    impersonating: boolean;
    /** What the app layout draws (App\Http\Inertia\ShellProps); null for guests. */
    shell: Shell | null;
}

export interface Shell {
    area: 'tenant' | 'landlord';
    /** Where the logo links to: the dashboard, or the tenants list in the landlord area. */
    homeUrl: string;
    menu: NavSection[];
    logos: { light: string; dark: string; miniLight: string; miniDark: string };
    /** The icons the header shows on small screens. */
    mobileIcons: { light: string; dark: string };
    docsUrl: string;
    org: { name: string; url: string };
    /** Signed in through the IdP (IAM): the user menu offers signing out everywhere. */
    signedInWithIdp: boolean;
    /** The landlord's announcement to the tenant, above every page. */
    announcement: { message: string; level: 'info' | 'warning' } | null;
    /** What Eazi billing needs the tenant to know (past due, on hold, over the staff limit); null when nothing. */
    billing: { kind: 'past_due' | 'read_only' | 'over_limit'; message: string; payUrl: string | null } | null;
    /** When the session runs out, and where its warning dialog goes. */
    session: { lifetimeSeconds: number; warnSeconds: number; keepAliveUrl: string; loginUrl: string; logoutUrl: string };
}

export interface NavSection {
    heading: string | null;
    items: (NavLink | NavGroup)[];
}

export interface NavLink {
    type: 'link';
    label: string;
    url: string;
    icon: NavIconName | null;
    active: boolean;
}

export interface NavGroup {
    type: 'group';
    label: string;
    icon: NavIconName;
    active: boolean;
    links: NavLink[];
}

export interface FlashMessage {
    type: 'success' | 'error' | 'warning' | 'info';
    /** A custom heading; null means none. */
    title: string | null;
    messages: string[];
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: SharedProps;
    }
}

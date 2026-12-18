import { usePage } from '@inertiajs/react';
import { IconPhoneFilled, IconShieldLockFilled } from '@tabler/icons-react';
import { type ReactNode, useEffect, useState } from 'react';
import { Announcement } from '@/components/shell/Announcement';
import { BillingNotice } from '@/components/shell/BillingNotice';
import { AppsMenu } from '@/components/shell/AppsMenu';
import { FlashMessages } from '@/components/shell/FlashMessages';
import { Footer } from '@/components/shell/Footer';
import { Header } from '@/components/shell/Header';
import { ImpersonationBanner } from '@/components/shell/ImpersonationBanner';
import { LocaleMenu } from '@/components/shell/LocaleMenu';
import { SessionTimeout } from '@/components/shell/SessionTimeout';
import { Sidebar } from '@/components/shell/Sidebar';
import { UserMenu } from '@/components/shell/UserMenu';
import { cn } from '@/lib/cn';
import { useTranslation } from '@/lib/i18n';
import { isSidebarCollapsed, setSidebarCollapsed } from '@/lib/preferences';
import { logout } from '@/routes';
import { logout as landlordLogout } from '@/routes/landlord';
import { everywhere as landlordLogoutEverywhere } from '@/routes/landlord/logout';
import { show as landlordTwoStep } from '@/routes/landlord/mfa';
import { update as updateLocale } from '@/routes/locale';
import { everywhere } from '@/routes/logout';
import { show as twoStep } from '@/routes/mfa';
import { show as ussd } from '@/routes/ussd';
import type { Shell } from '@/types/inertia';

/**
 * The signed-in layout, for a tenant's staff and the landlord area alike (`shell.area` tells them apart), as
 * tenant/layouts/base.blade.php and landlord/layouts/app.blade.php drew it. Pages get it as their persistent layout
 * (app.tsx), so the sidebar keeps its state and scroll position between visits.
 */
export function AppLayout({ children }: { children: ReactNode }) {
    const { shell } = usePage().props;

    if (shell === null) {
        // A page for guests that forgot to set its own layout: show it bare rather than break.
        return <>{children}</>;
    }

    return <SignedInLayout shell={shell}>{children}</SignedInLayout>;
}

function SignedInLayout({ shell, children }: { shell: Shell; children: ReactNode }) {
    const { t } = useTranslation();
    const { app, tenant, impersonating, features } = usePage().props;
    const [drawerOpen, setDrawerOpen] = useState(false);
    const [collapsed, setCollapsed] = useState(isSidebarCollapsed);
    const [hovering, setHovering] = useState(false);
    const isTenant = shell.area === 'tenant';
    const name = isTenant ? (tenant?.name ?? app.name) : app.name;

    // A visit from the drawer closes it, as the Blade drawer closed on page load.
    const url = usePage().url;
    useEffect(() => setDrawerOpen(false), [url]);

    const toggleCollapsed = () => {
        setCollapsed(!collapsed);
        setSidebarCollapsed(!collapsed);
    };

    return (
        <div className={cn('sgh-shell', collapsed && 'is-collapsed')}>
            <Sidebar
                shell={shell}
                name={name}
                initials={isTenant ? wordInitials(name) : name.slice(0, 2).toLocaleUpperCase()}
                kind={t(isTenant ? 'navigation.tenant_kind' : 'navigation.landlord_kind')}
                drawerOpen={drawerOpen}
                onCloseDrawer={() => setDrawerOpen(false)}
                collapsed={collapsed}
                hovering={hovering}
                onToggleCollapsed={toggleCollapsed}
                onHoverChange={setHovering}
            />
            <div className="sgh-wrapper flex grow flex-col">
                <Header
                    shell={shell}
                    appName={app.name}
                    badge={t(isTenant ? 'navigation.tenant_kind' : 'navigation.landlord_kind')}
                    onOpenMenu={() => setDrawerOpen(true)}
                    actions={
                        isTenant ? (
                            <>
                                <AppsMenu />
                                <LocaleMenu updateUrl={updateLocale.url()} />
                                <UserMenu
                                    // Two-step verification and the USSD PIN belong to the real user, so they are left out while impersonating.
                                    links={
                                        impersonating
                                            ? []
                                            : [
                                                  { href: twoStep.url(), label: t('two_step.title'), icon: IconShieldLockFilled, inertia: true },
                                                  ...(features.ussd ? [{ href: ussd.url(), label: t('ussd.title'), icon: IconPhoneFilled, inertia: true }] : []),
                                              ]
                                    }
                                    logoutUrl={logout.url()}
                                    logoutEverywhereUrl={shell.signedInWithIdp ? everywhere.url() : null}
                                />
                            </>
                        ) : (
                            <UserMenu
                                links={[{ href: landlordTwoStep.url(), label: t('two_step.title'), icon: IconShieldLockFilled, inertia: true }]}
                                logoutUrl={landlordLogout.url()}
                                logoutEverywhereUrl={shell.signedInWithIdp ? landlordLogoutEverywhere.url() : null}
                            />
                        )
                    }
                />
                <main className="grow pt-5" id="content" data-page-transition>
                    {isTenant && <ImpersonationBanner />}
                    <Announcement announcement={shell.announcement} />
                    <BillingNotice notice={shell.billing} />
                    <FlashMessages />
                    {children}
                </main>
                <Footer org={shell.org} />
            </div>
            <SessionTimeout session={shell.session} />
        </div>
    );
}

/** "Savanna Relief Trust" → "SR", as the Blade sidebar did it. */
function wordInitials(name: string): string {
    return name
        .trim()
        .split(/\s+/)
        .filter(Boolean)
        .map((word) => word.charAt(0).toLocaleUpperCase())
        .slice(0, 2)
        .join('');
}

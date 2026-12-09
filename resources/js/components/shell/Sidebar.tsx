import { Link } from '@inertiajs/react';
import { IconChevronLeft } from '@tabler/icons-react';
import { SidebarMenu } from '@/components/navigation/SidebarMenu';
import { cn } from '@/lib/cn';
import { useTranslation } from '@/lib/i18n';
import type { Shell } from '@/types/inertia';

/**
 * The fixed sidebar: full width, collapsed to icons on large screens
 * (widening again while hovered), or a drawer on small ones. The collapsing is the `is-collapsed` class on the shell
 * (AppLayout) and design-system.css.
 */
export function Sidebar({
    shell,
    name,
    initials,
    kind,
    drawerOpen,
    onCloseDrawer,
    collapsed,
    hovering,
    onToggleCollapsed,
    onHoverChange,
}: {
    shell: Shell;
    /** The tenant (or Flow Ledger, in the landlord area) shown in the card at the top. */
    name: string;
    initials: string;
    kind: string;
    drawerOpen: boolean;
    onCloseDrawer: () => void;
    collapsed: boolean;
    hovering: boolean;
    onToggleCollapsed: () => void;
    onHoverChange: (hovering: boolean) => void;
}) {
    const { t } = useTranslation();

    return (
        <>
            {drawerOpen && <div className="fixed inset-0 z-10 bg-foreground/40 lg:hidden" onClick={onCloseDrawer} aria-hidden />}
            <div
                id="sidebar"
                className={cn(
                    'sgh-sidebar fixed bottom-0 top-0 z-20 shrink-0 flex-col items-stretch border-e border-e-border bg-background pt-3 lg:flex',
                    drawerOpen ? 'flex' : 'hidden',
                    collapsed && hovering && 'is-hover-expanded',
                )}
                onMouseEnter={() => onHoverChange(true)}
                onMouseLeave={() => onHoverChange(false)}
            >
                <div className="relative hidden shrink-0 items-center justify-between px-3 lg:flex lg:px-6" id="sidebar_header">
                    <Link className="dark:hidden" href={shell.homeUrl}>
                        <img className="default-logo" src={shell.logos.light} alt={t('common.logo')} />
                        <img className="small-logo" src={shell.logos.miniLight} alt={t('common.logo')} />
                    </Link>
                    <Link className="hidden dark:block" href={shell.homeUrl}>
                        <img className="default-logo" src={shell.logos.dark} alt={t('common.logo')} />
                        <img className="small-logo" src={shell.logos.miniDark} alt={t('common.logo')} />
                    </Link>
                    <button
                        type="button"
                        onClick={onToggleCollapsed}
                        aria-expanded={!collapsed}
                        aria-label={t('common.toggle_sidebar')}
                        className="sgh-btn sgh-btn-outline sgh-btn-icon absolute start-full top-2/4 hidden size-[30px] -translate-x-2/4 -translate-y-2/4 lg:inline-flex rtl:translate-x-2/4"
                        id="sidebar_toggle"
                    >
                        <span className={cn('inline-flex transition-transform duration-300', collapsed && 'rotate-180 rtl:rotate-0')}>
                            <IconChevronLeft className="rtl:rotate-180" aria-hidden />
                        </span>
                    </button>
                </div>
                <div className="hidden shrink-0 px-3 pt-4 lg:block lg:px-6">
                    <div className="sgh-sidebar-tenant-card">
                        <span className="sgh-sidebar-tenant-avatar">{initials || '?'}</span>
                        <span className="min-w-0 flex-1">
                            <span className="sgh-sidebar-tenant-name">{name}</span>
                            <span className="sgh-sidebar-tenant-kind">{kind}</span>
                        </span>
                    </div>
                </div>
                <div className="flex min-h-0 grow py-5 pe-2" id="sidebar_content">
                    <div className="flex min-h-0 grow overflow-y-auto pe-1 ps-2 lg:pe-3 lg:ps-5" id="sidebar_scrollable">
                        <SidebarMenu menu={shell.menu} />
                    </div>
                </div>
                <div className="hidden shrink-0 px-3 pb-4 lg:block lg:px-6">
                    <div className="sgh-sidebar-help-card">
                        <div className="sgh-sidebar-help-title">{t('navigation.need_help')}</div>
                        <div className="sgh-sidebar-help-body">
                            <a className="sgh-link" href={shell.docsUrl} target="_blank" rel="noopener">
                                {t('navigation.need_help_body')}
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </>
    );
}

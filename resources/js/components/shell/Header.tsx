import { Link } from '@inertiajs/react';
import { IconMenu } from '@tabler/icons-react';
import type { ReactNode } from 'react';
import { useTranslation } from '@/lib/i18n';
import type { Shell } from '@/types/inertia';

/**
 * The fixed top bar: on small screens the app icon and the menu button, on
 * large ones the app name and the area badge; the menus (`actions`) on the end.
 */
export function Header({ shell, appName, badge, onOpenMenu, actions }: { shell: Shell; appName: string; badge: string; onOpenMenu: () => void; actions: ReactNode }) {
    const { t } = useTranslation();

    return (
        <header className="sgh-header fixed end-0 top-0 z-10 flex shrink-0 items-stretch border-b border-border bg-background" id="header">
            <div className="sgh-container-fixed flex items-stretch justify-between lg:gap-4" id="headerContainer">
                <div className="-ms-1 flex items-center gap-2.5 lg:hidden">
                    <Link className="shrink-0 dark:hidden" href={shell.homeUrl}>
                        <img className="max-h-[25px] w-full" src={shell.mobileIcons.light} alt={t('common.logo')} />
                    </Link>
                    <Link className="hidden shrink-0 dark:block" href={shell.homeUrl}>
                        <img className="max-h-[25px] w-full" src={shell.mobileIcons.dark} alt={t('common.logo')} />
                    </Link>
                    <div className="flex items-center">
                        <button type="button" className="sgh-btn sgh-btn-icon sgh-btn-ghost" onClick={onOpenMenu} aria-label={t('common.open_menu')}>
                            <IconMenu aria-hidden />
                        </button>
                    </div>
                </div>
                <div className="flex items-stretch gap-4 lg:gap-7.5">
                    <div className="hidden items-center gap-2.5 lg:flex">
                        <span className="text-lg font-semibold leading-none tracking-tight text-foreground">{appName}</span>
                        <span className="sgh-badge sgh-badge-accent font-mono uppercase tracking-wider">{badge}</span>
                    </div>
                </div>
                <div className="flex items-center gap-2.5">{actions}</div>
            </div>
        </header>
    );
}

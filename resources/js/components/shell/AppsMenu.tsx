import { Popover, PopoverButton, PopoverPanel } from '@headlessui/react';
import { IconGridDots } from '@tabler/icons-react';
import { useEffect, useState } from 'react';
import { buttonClasses } from '@/components/ui/Button';
import { useTranslation } from '@/lib/i18n';
import { index } from '@/routes/apps';

interface LinkedApp {
    name: string;
    sign_in_url: string;
    homepage_url: string | null;
}

type AppsState = { status: 'loading' } | { status: 'error' } | { status: 'ready'; apps: LinkedApp[] };

/**
 * The other apps the tenant uses (from IAM), as tenant/partials/topbar-apps-dropdown drew it. They load the first time
 * the menu opens.
 */
export function AppsMenu() {
    const { t } = useTranslation();

    return (
        <Popover className="relative shrink-0">
            <PopoverButton className={buttonClasses({ variant: 'ghost', iconOnly: true })} aria-label={t('navigation.apps')} title={t('navigation.apps')}>
                <IconGridDots aria-hidden />
            </PopoverButton>
            <PopoverPanel className="sgh-dropdown-panel w-[340px] max-sm:fixed max-sm:inset-x-4 max-sm:top-16 max-sm:w-auto">
                <AppsList />
            </PopoverPanel>
        </Popover>
    );
}

/** Mounted only while the panel is open, so the list is fetched on demand. */
function AppsList() {
    const { t } = useTranslation();
    const [state, setState] = useState<AppsState>(() => (cache ? { status: 'ready', apps: cache } : { status: 'loading' }));

    useEffect(() => {
        if (cache) {
            return;
        }

        const controller = new AbortController();
        fetch(index.url(), { headers: { Accept: 'application/json' }, credentials: 'same-origin', signal: controller.signal })
            .then((response) => (response.ok ? (response.json() as Promise<{ data?: LinkedApp[] }>) : Promise.reject(new Error(String(response.status)))))
            .then((body) => {
                cache = Array.isArray(body.data) ? body.data : [];
                setState({ status: 'ready', apps: cache });
            })
            .catch(() => {
                if (!controller.signal.aborted) {
                    setState({ status: 'error' });
                }
            });

        return () => controller.abort();
    }, []);

    return (
        <>
            <div className="px-2.5 py-1.5 text-xs font-semibold uppercase tracking-wider text-muted-foreground">{t('navigation.apps')}</div>
            {state.status === 'loading' && <p className="px-2.5 py-2 text-sm text-muted-foreground">{t('navigation.apps_loading')}</p>}
            {state.status === 'error' && <p className="px-2.5 py-2 text-sm text-muted-foreground">{t('navigation.apps_unavailable')}</p>}
            {state.status === 'ready' && state.apps.length === 0 && (
                <p className="px-2.5 py-2 text-sm text-muted-foreground">{t('navigation.apps_empty')}</p>
            )}
            {state.status === 'ready' && state.apps.length > 0 && (
                <ul className="flex flex-col">
                    {state.apps.map((app) => (
                        <li key={app.sign_in_url} className="flex items-center justify-between gap-3 rounded-md px-2.5 py-2 hover:bg-accent">
                            <span className="truncate text-sm font-medium text-foreground">{app.name}</span>
                            <span className="flex shrink-0 items-center gap-1.5">
                                {app.homepage_url && (
                                    <a href={app.homepage_url} target="_blank" rel="noopener noreferrer" className={buttonClasses({ variant: 'outline', size: 'sm' })}>
                                        {t('navigation.apps_homepage')}
                                    </a>
                                )}
                                <a href={app.sign_in_url} target="_blank" rel="noopener noreferrer" className={buttonClasses({ variant: 'primary', size: 'sm' })}>
                                    {t('navigation.apps_sign_in')}
                                </a>
                            </span>
                        </li>
                    ))}
                </ul>
            )}
        </>
    );
}

/** The apps don't change while a page is open: fetch them once per page load, like the Blade menu. */
let cache: LinkedApp[] | null = null;

import { router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { cn } from '@/lib/cn';
import { useTranslation } from '@/lib/i18n';
import { currentTheme, setTheme } from '@/lib/preferences';

/**
 * The language menu and dark mode switch above a signed-out page's heading, as the Blade sign-in pages drew them.
 * Choosing a language posts it to `updateUrl` (the workspace's or the landlord area's locale route), and the page comes
 * back in it.
 */
export function AuthToolbar({ updateUrl, selectId }: { updateUrl: string; selectId: string }) {
    const { t } = useTranslation();
    const { code, available } = usePage().props.locale;
    const [dark, setDark] = useState(() => currentTheme() === 'dark');

    const toggleTheme = () => {
        setTheme(dark ? 'light' : 'dark');
        setDark(!dark);
    };

    return (
        <div className="mb-7 flex items-center justify-end gap-2">
            <form method="POST" action={updateUrl} onSubmit={(event) => event.preventDefault()}>
                <label className="sr-only" htmlFor={selectId}>
                    {t('navigation.language')}
                </label>
                <select
                    id={selectId}
                    name="locale"
                    className="h-8 rounded-md border border-border bg-background px-2 text-xs text-foreground"
                    value={code}
                    onChange={(event) => router.post(updateUrl, { locale: event.target.value }, { preserveScroll: true })}
                >
                    {available.map((locale) => (
                        <option key={locale.code} value={locale.code}>
                            {locale.label}
                        </option>
                    ))}
                </select>
            </form>
            <div className="flex items-center gap-2">
                <button
                    type="button"
                    role="switch"
                    aria-checked={dark}
                    onClick={toggleTheme}
                    className={cn('sgh-switch', dark ? 'bg-primary' : 'bg-muted')}
                    aria-label={t('navigation.dark_mode')}
                >
                    <span className={cn('sgh-switch-thumb', dark ? 'translate-x-[18px]' : 'translate-x-0.5')} />
                </button>
            </div>
        </div>
    );
}

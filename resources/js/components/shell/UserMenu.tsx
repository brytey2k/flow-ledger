import { CloseButton, Popover, PopoverButton, PopoverPanel } from '@headlessui/react';
import { Link, router, usePage } from '@inertiajs/react';
import { type Icon, IconChevronDownFilled, IconMoonFilled } from '@tabler/icons-react';
import { useState } from 'react';
import { useTranslation } from '@/lib/i18n';
import { currentTheme, setTheme } from '@/lib/preferences';

/** One entry of the account menu. */
export interface AccountMenuLink {
    href: string;
    label: string;
    icon: Icon;
    /** Opens a React page as an Inertia visit; otherwise a plain link. */
    inertia: boolean;
}

/**
 * The account menu at the end of the header, as the Blade topbar-user-dropdown partials drew it. Each area passes its
 * own links and sign-out URLs.
 */
export function UserMenu({ links, logoutUrl, logoutEverywhereUrl = null }: { links: AccountMenuLink[]; logoutUrl: string; logoutEverywhereUrl?: string | null }) {
    const { t } = useTranslation();
    const user = usePage().props.auth.user;
    const name = user?.name.trim() || t('common.user');
    const initial = name.charAt(0).toLocaleUpperCase() || 'U';
    const [dark, setDark] = useState(() => currentTheme() === 'dark');

    const toggleTheme = () => {
        setDark(!dark);
        setTheme(dark ? 'light' : 'dark');
    };

    return (
        <Popover className="relative shrink-0">
            <PopoverButton className="sgh-btn sgh-btn-outline sgh-btn-sm shrink-0 gap-2 !rounded-full py-1 pe-2.5 ps-1" aria-label={name}>
                <span className="flex size-7 shrink-0 items-center justify-center rounded-full bg-primary text-xs font-semibold text-primary-foreground">{initial}</span>
                <IconChevronDownFilled className="size-2.5 text-muted-foreground" aria-hidden />
            </PopoverButton>
            <PopoverPanel className="sgh-dropdown-panel w-[250px]">
                <div className="flex items-center justify-between gap-1.5 px-2.5 py-1.5">
                    <div className="flex min-w-0 items-center gap-2">
                        <span className="flex size-9 shrink-0 items-center justify-center rounded-full bg-primary text-sm font-semibold text-primary-foreground">
                            {initial}
                        </span>
                        <div className="flex min-w-0 flex-col gap-1.5">
                            <span className="truncate text-sm font-semibold leading-none text-foreground">{name}</span>
                            <span className="truncate text-xs font-medium leading-none text-secondary-foreground">{user?.email}</span>
                        </div>
                    </div>
                    <span className="sgh-badge sgh-badge-sm sgh-badge-primary sgh-badge-outline">Pro</span>
                </div>
                <div className="sgh-dropdown-separator" />
                {links.length > 0 && (
                    <>
                        <div className="py-1">
                            {links.map((link) => (
                                <AccountLink key={link.href} link={link} />
                            ))}
                        </div>
                        <div className="sgh-dropdown-separator" />
                    </>
                )}
                <div className="mb-2.5 flex flex-col gap-3.5 px-2.5 pt-1.5">
                    <div className="flex items-center justify-between gap-2">
                        <span className="flex items-center gap-2">
                            <IconMoonFilled className="size-4 text-muted-foreground" aria-hidden />
                            <span className="text-2sm font-medium">{t('navigation.dark_mode')}</span>
                        </span>
                        <button
                            type="button"
                            role="switch"
                            aria-checked={dark}
                            onClick={toggleTheme}
                            className={`sgh-switch ${dark ? 'bg-primary' : 'bg-muted'}`}
                            aria-label={t('navigation.dark_mode')}
                        >
                            <span className={`sgh-switch-thumb ${dark ? 'translate-x-[18px]' : 'translate-x-0.5'}`} />
                        </button>
                    </div>
                    <button type="button" className="sgh-btn sgh-btn-outline w-full justify-center" onClick={() => router.post(logoutUrl)}>
                        {t('navigation.logout')}
                    </button>
                    {logoutEverywhereUrl && (
                        <button
                            type="button"
                            className="sgh-btn sgh-btn-ghost sgh-btn-sm -mt-2 w-full justify-center text-secondary-foreground"
                            onClick={() => router.post(logoutEverywhereUrl)}
                        >
                            {t('sso.sign_out_everywhere')}
                        </button>
                    )}
                </div>
            </PopoverPanel>
        </Popover>
    );
}

/** A menu entry: an Inertia visit that closes the menu, or a plain link. */
function AccountLink({ link }: { link: AccountMenuLink }) {
    const Icon = link.icon;
    const content = (
        <>
            <Icon aria-hidden />
            {link.label}
        </>
    );

    if (!link.inertia) {
        return (
            <a href={link.href} className="sgh-dropdown-item">
                {content}
            </a>
        );
    }

    return (
        <CloseButton as={Link} href={link.href} className="sgh-dropdown-item">
            {content}
        </CloseButton>
    );
}

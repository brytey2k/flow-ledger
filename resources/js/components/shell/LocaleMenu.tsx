import { CloseButton, Popover, PopoverButton, PopoverPanel } from '@headlessui/react';
import { router, usePage } from '@inertiajs/react';
import { IconChevronDownFilled, IconCircleCheckFilled } from '@tabler/icons-react';
import { cn } from '@/lib/cn';
import { useTranslation } from '@/lib/i18n';

/**
 * The language menu, as tenant/partials/topbar-locale-dropdown drew it. The server sends the page back in the new
 * language, and the translations follow the `locale` prop.
 */
export function LocaleMenu({ updateUrl }: { updateUrl: string }) {
    const { t } = useTranslation();
    const { code, available } = usePage().props.locale;
    const current = available.find((locale) => locale.code === code) ?? available[0];

    return (
        <Popover className="relative shrink-0">
            <PopoverButton className="sgh-btn sgh-btn-outline sgh-btn-sm gap-1.5" aria-label={t('navigation.language')}>
                {current && <img alt="" className="inline-block size-4 rounded-full" src={current.flag} />}
                <span className="hidden sm:inline">{current?.label ?? code}</span>
                <IconChevronDownFilled className="size-2.5" aria-hidden />
            </PopoverButton>
            <PopoverPanel className="sgh-dropdown-panel w-[180px]">
                <ul>
                    {available.map((locale) => (
                        <li key={locale.code}>
                            <CloseButton
                                as="button"
                                type="button"
                                lang={locale.code.replace('_', '-')}
                                className={cn('sgh-dropdown-item', locale.code === code && 'bg-accent')}
                                onClick={() => router.post(updateUrl, { locale: locale.code }, { preserveScroll: true })}
                            >
                                <span className="flex items-center gap-2">
                                    <img alt="" className="inline-block size-4 rounded-full" src={locale.flag} />
                                    <span>{locale.label}</span>
                                </span>
                                {locale.code === code && <IconCircleCheckFilled className="ms-auto size-4 text-green-500" aria-hidden />}
                            </CloseButton>
                        </li>
                    ))}
                </ul>
            </PopoverPanel>
        </Popover>
    );
}

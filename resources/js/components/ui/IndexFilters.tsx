import { Form, Link } from '@inertiajs/react';
import { IconAdjustmentsHorizontal, IconSearch } from '@tabler/icons-react';
import type { ReactNode } from 'react';
import { useTranslation } from '@/lib/i18n';

/**
 * The search-and-filter card above a list, as <x-index-filters> drew it. It submits as a GET visit, so the filters land
 * in the URL; extra fields (selects, dates) go in `children` and sit beside the search box.
 */
export function IndexFilters({
    action,
    query,
    searchPlaceholder,
    children,
}: {
    /** The list's own URL: filtering and clearing both go there. */
    action: string;
    /** The current search text. */
    query: string | null;
    searchPlaceholder?: string;
    children?: ReactNode;
}) {
    const { t } = useTranslation();

    return (
        <Form action={action} method="get" options={{ preserveScroll: true }} className="sgh-card mb-5 p-4 lg:p-5">
            <div className="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <div className="flex flex-col gap-1 lg:col-span-2">
                    <label htmlFor="q" className="sgh-form-label">
                        {t('common.search')}
                    </label>
                    <div className="relative">
                        <IconSearch className="pointer-events-none absolute start-3 top-1/2 -translate-y-1/2 text-muted-foreground" aria-hidden />
                        <input
                            id="q"
                            name="q"
                            type="search"
                            defaultValue={query ?? ''}
                            placeholder={searchPlaceholder ?? t('common.search_placeholder')}
                            className="sgh-input w-full ps-10"
                        />
                    </div>
                </div>
                {children}
            </div>
            <div className="mt-4 flex flex-wrap items-center gap-2">
                <button type="submit" className="sgh-btn sgh-btn-primary">
                    <IconAdjustmentsHorizontal aria-hidden />
                    {t('common.apply_filters')}
                </button>
                <Link href={action} className="sgh-btn sgh-btn-light">
                    {t('common.clear_filters')}
                </Link>
            </div>
        </Form>
    );
}

import { usePage } from '@inertiajs/react';
import { IconFileArrowRight } from '@tabler/icons-react';
import type { RouteDefinition, RouteQueryOptions } from '@/wayfinder';
import { useTranslation } from '@/lib/i18n';

/**
 * The CSV and PDF download links on a report, as the Blade `export-buttons` partial drew them. Each is the report's
 * export route with the page's own filters (its query string) and the format: plain links, as they are downloads.
 */
export function ExportButtons({ route }: { route: (options?: RouteQueryOptions) => RouteDefinition<'get'> }) {
    const { t } = useTranslation();
    const { url } = usePage();
    const query = Object.fromEntries(new URL(url, window.location.origin).searchParams);
    const href = (format: 'csv' | 'pdf'): string => route({ query: { ...query, format } }).url;

    return (
        <div className="flex items-center gap-2">
            <a href={href('csv')} className="sgh-btn sgh-btn-sm sgh-btn-light">
                <IconFileArrowRight className="mr-1 text-success" aria-hidden />
                {t('reports.csv')}
            </a>
            <a href={href('pdf')} className="sgh-btn sgh-btn-sm sgh-btn-light">
                <IconFileArrowRight className="mr-1 text-danger" aria-hidden />
                {t('reports.pdf')}
            </a>
        </div>
    );
}

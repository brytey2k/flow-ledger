import { Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { useTranslation } from '@/lib/i18n';
import type { PaginationData } from '@/generated/data';

/** How many page numbers show either side of the current one, as Laravel's UrlWindow (onEachSide 3). */
const ON_EACH_SIDE = 3;

const CHEVRON_LEFT = 'M12.707 5.293a1 1 0 010 1.414L9.414 10l3.293 3.293a1 1 0 01-1.414 1.414l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 0z';
const CHEVRON_RIGHT = 'M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z';

const EDGE = 'inline-flex items-center px-4 py-2 text-sm font-medium bg-white border border-gray-300 leading-5 rounded-md dark:bg-gray-800 dark:border-gray-600';
const PAGE = 'inline-flex items-center px-4 py-2 -ml-px text-sm font-medium text-gray-700 bg-white border border-gray-300 leading-5 dark:bg-gray-800 dark:border-gray-600 dark:text-gray-300';
const LINK_STATES =
    'hover:text-gray-700 focus:outline-none focus:ring ring-gray-300 focus:border-blue-300 active:bg-gray-100 active:text-gray-700 transition ease-in-out duration-150 dark:hover:text-gray-300 dark:active:bg-gray-700 dark:focus:border-blue-800 hover:bg-gray-100 dark:hover:bg-gray-900';
const ARROW = 'inline-flex items-center px-2 py-2 text-sm font-medium text-gray-500 bg-white border border-gray-300 leading-5 dark:border-gray-600';

/**
 * The pager under a paged list, drawn as Laravel's own Tailwind pagination view (`$paginator->links()`) drew it on the
 * Blade pages. Each link is the current URL with its page changed, so the list's filters carry over. Draws nothing for
 * a single page. A page with two paged lists names each list's parameter with `pageName`, as the paginator was told.
 */
export function Pagination({ pagination, pageName = 'page' }: { pagination: PaginationData; pageName?: string }) {
    const { t } = useTranslation();
    const { url } = usePage();
    const { currentPage, lastPage, total, from, to } = pagination;

    if (lastPage <= 1) {
        return null;
    }

    const pageUrl = (page: number): string => {
        const target = new URL(url, window.location.origin);
        target.searchParams.set(pageName, String(page));

        return target.pathname + target.search;
    };
    const onFirst = currentPage <= 1;
    const onLast = currentPage >= lastPage;
    const previous = t('pagination.previous').replace('&laquo;', '«');
    const next = t('pagination.next').replace('&raquo;', '»');

    return (
        <nav role="navigation" aria-label={t('pagination.navigation')}>
            <div className="flex items-center justify-between gap-2 sm:hidden">
                {onFirst ? (
                    <span className={`${EDGE} cursor-not-allowed text-gray-600 dark:bg-gray-700 dark:text-gray-300`}>{previous}</span>
                ) : (
                    <Link href={pageUrl(currentPage - 1)} rel="prev" className={`${EDGE} text-gray-800 dark:text-gray-200 ${LINK_STATES}`}>
                        {previous}
                    </Link>
                )}
                {onLast ? (
                    <span className={`${EDGE} cursor-not-allowed text-gray-600 dark:bg-gray-700 dark:text-gray-300`}>{next}</span>
                ) : (
                    <Link href={pageUrl(currentPage + 1)} rel="next" className={`${EDGE} text-gray-800 dark:text-gray-200 ${LINK_STATES}`}>
                        {next}
                    </Link>
                )}
            </div>

            <div className="hidden sm:flex sm:flex-1 sm:items-center sm:justify-between sm:gap-2">
                <div>
                    <p className="text-sm leading-5 text-gray-700 dark:text-gray-600">
                        {t('pagination.showing')}{' '}
                        {from !== null ? (
                            <>
                                <span className="font-medium">{from}</span> {t('pagination.to')} <span className="font-medium">{to}</span>
                            </>
                        ) : (
                            0
                        )}{' '}
                        {t('pagination.of')} <span className="font-medium">{total}</span> {t('pagination.results')}
                    </p>
                </div>

                <div>
                    <span className="inline-flex rounded-md shadow-sm rtl:flex-row-reverse">
                        {onFirst ? (
                            <span aria-disabled="true" aria-label={previous}>
                                <span className={`${ARROW} cursor-not-allowed rounded-l-md dark:bg-gray-700 dark:text-gray-400`} aria-hidden="true">
                                    <Chevron path={CHEVRON_LEFT} />
                                </span>
                            </span>
                        ) : (
                            <Link href={pageUrl(currentPage - 1)} rel="prev" className={`${ARROW} rounded-l-md ${LINK_STATES} dark:bg-gray-800 dark:text-gray-300`} aria-label={previous}>
                                <Chevron path={CHEVRON_LEFT} />
                            </Link>
                        )}

                        {elements(currentPage, lastPage).map((element, index) =>
                            element === '...' ? (
                                <span key={`dots-${index}`} aria-disabled="true">
                                    <span className={`${PAGE} cursor-default`}>...</span>
                                </span>
                            ) : element === currentPage ? (
                                <span key={element} aria-current="page">
                                    <span className={`${PAGE} cursor-default !bg-gray-200 dark:!bg-gray-700`}>{element}</span>
                                </span>
                            ) : (
                                <Link key={element} href={pageUrl(element)} className={`${PAGE} ${LINK_STATES}`} aria-label={t('pagination.go_to_page', { page: element })}>
                                    {element}
                                </Link>
                            ),
                        )}

                        {onLast ? (
                            <span aria-disabled="true" aria-label={next}>
                                <span className={`${ARROW} -ml-px cursor-not-allowed rounded-r-md dark:bg-gray-700 dark:text-gray-400`} aria-hidden="true">
                                    <Chevron path={CHEVRON_RIGHT} />
                                </span>
                            </span>
                        ) : (
                            <Link href={pageUrl(currentPage + 1)} rel="next" className={`${ARROW} -ml-px rounded-r-md ${LINK_STATES} dark:bg-gray-800 dark:text-gray-300`} aria-label={next}>
                                <Chevron path={CHEVRON_RIGHT} />
                            </Link>
                        )}
                    </span>
                </div>
            </div>
        </nav>
    );
}

function Chevron({ path }: { path: string }): ReactNode {
    return (
        <svg className="h-5 w-5" fill="currentColor" viewBox="0 0 20 20" aria-hidden>
            <path fillRule="evenodd" d={path} clipRule="evenodd" />
        </svg>
    );
}

/**
 * The page numbers and gaps, as Laravel's UrlWindow lays them out: every page when there are few, otherwise the first
 * two, a window around the current page and the last two, with "..." between.
 */
export function elements(current: number, last: number): (number | '...')[] {
    const range = (from: number, to: number): number[] => Array.from({ length: Math.max(0, to - from + 1) }, (_, i) => from + i);
    const window = ON_EACH_SIDE * 2;

    if (last < window + 8) {
        return range(1, last);
    }

    if (current <= window) {
        return [...range(1, window + 2), '...', ...range(last - 1, last)];
    }

    if (current > last - window) {
        return [...range(1, 2), '...', ...range(last - (window + 2) + 1, last)];
    }

    return [...range(1, 2), '...', ...range(current - ON_EACH_SIDE, current + ON_EACH_SIDE), '...', ...range(last - 1, last)];
}

import { usePage } from '@inertiajs/react';
import { useMemo } from 'react';

export type Formatters = {
    date: (iso: string) => string;
    time: (iso: string) => string;
    number: (value: number) => string;
    /** A sum of money without its currency, to two places: "1,234.50". */
    amount: (value: number) => string;
};

/**
 * Formats dates in the page's language and the app's timezone, as Carbon's translatedFormat() does on the server, and
 * whole numbers and sums of money with the language's grouping, as number_format() does.
 *
 *     const { date, time, number, amount } = useFormatters();
 *     date(level.createdAt); // "Dec 04, 2026"
 *     time(level.createdAt); // "9:30 AM"
 *     number(1234); // "1,234"
 *     amount(1234.5); // "1,234.50"
 */
export function useFormatters(): Formatters {
    const { locale, app } = usePage().props;

    return useMemo(() => {
        const dateFormat = new Intl.DateTimeFormat(locale.htmlLang, { year: 'numeric', month: 'short', day: '2-digit', timeZone: app.timezone });
        const timeFormat = new Intl.DateTimeFormat(locale.htmlLang, { hour: 'numeric', minute: '2-digit', timeZone: app.timezone });
        const numberFormat = new Intl.NumberFormat(locale.htmlLang, { maximumFractionDigits: 0 });
        const amountFormat = new Intl.NumberFormat(locale.htmlLang, { minimumFractionDigits: 2, maximumFractionDigits: 2 });

        return {
            date: (iso: string) => dateFormat.format(new Date(iso)),
            time: (iso: string) => timeFormat.format(new Date(iso)),
            number: (value: number) => numberFormat.format(value),
            amount: (value: number) => amountFormat.format(value),
        };
    }, [locale.htmlLang, app.timezone]);
}

import { usePage } from '@inertiajs/react';
import { useCallback, useEffect, useSyncExternalStore } from 'react';

/** Translation lines keyed `group.key`, as `php artisan app:export-frontend-data` writes them. */
export type Messages = Record<string, string>;

export type Replacements = Record<string, string | number>;

interface State {
    locale: string;
    messages: Messages;
}

const loaders = import.meta.glob<Messages>('../generated/lang/*.json', { import: 'default' });

let state: State = { locale: '', messages: {} };
const listeners = new Set<() => void>();
/** Each locale's lines, fetched once: switching back to a language loaded before needs no request. */
const cache = new Map<string, Promise<Messages>>();
/** The locale asked for last: when two switches overlap, the later one wins, whichever loads first. */
let requested = '';

/**
 * Loads a locale's lines (one request each, cached) and makes them current. Unknown locales load English.
 */
export function loadLocale(locale: string): Promise<void> {
    requested = locale;
    if (state.locale === locale) {
        return Promise.resolve();
    }

    const loader = loaders[`../generated/lang/${locale}.json`] ?? loaders['../generated/lang/en.json'];
    if (!loader) {
        return Promise.reject(new Error(`No translations were exported for "${locale}" or "en".`));
    }

    let loading = cache.get(locale);
    if (!loading) {
        loading = loader();
        cache.set(locale, loading);
    }

    return loading.then((messages) => {
        if (requested !== locale || state.locale === locale) {
            return;
        }

        state = { locale, messages };
        listeners.forEach((listener) => listener());
    });
}

/** The locale whose lines are current. */
export function activeLocale(): string {
    return state.locale;
}

/**
 * Sets `<html lang dir>` for the page's locale, as the Blade layouts do.
 */
export function applyDocumentLocale(htmlLang: string, direction: 'ltr' | 'rtl'): void {
    document.documentElement.lang = htmlLang;
    document.documentElement.dir = direction;
}

/**
 * Laravel's `__()`: the line for `key` with `:placeholder`s replaced, or the key itself when there is no line.
 */
export function translate(messages: Messages, key: string, replace: Replacements = {}): string {
    return makeReplacements(messages[key] ?? key, replace);
}

/**
 * Laravel's `trans_choice()`: picks the form of `key` for `count` (`{0} None|{1} One|[2,*] :count`, or
 * `Member|Members`), then replaces placeholders, `:count` included.
 */
export function translateChoice(
    messages: Messages,
    locale: string,
    key: string,
    count: number,
    replace: Replacements = {},
): string {
    const line = messages[key];
    if (line === undefined) {
        return key;
    }

    // Laravel sets :count itself, over any `count` in the replacements.
    return makeReplacements(chooseForm(line, count, locale), { ...replace, count });
}

/**
 * Translation functions for the page's locale. Re-renders the component once a newly chosen locale has loaded.
 */
export function useTranslation(): {
    t: (key: string, replace?: Replacements) => string;
    tChoice: (key: string, count: number, replace?: Replacements) => string;
    locale: string;
} {
    const pageLocale = usePage().props.locale.code;
    const current = useSyncExternalStore(subscribe, getState);

    useEffect(() => {
        void loadLocale(pageLocale);
    }, [pageLocale]);

    const t = useCallback((key: string, replace?: Replacements) => translate(current.messages, key, replace), [current]);
    const tChoice = useCallback(
        (key: string, count: number, replace?: Replacements) =>
            translateChoice(current.messages, current.locale, key, count, replace),
        [current],
    );

    return { t, tChoice, locale: current.locale };
}

function subscribe(listener: () => void): () => void {
    listeners.add(listener);

    return () => listeners.delete(listener);
}

function getState(): State {
    return state;
}

/**
 * Replaces `:name`, `:Name` and `:NAME` with the value, the value with its first letter upper-cased, and the value
 * upper-cased, as Laravel's Translator::makeReplacements() does. Longer names win (`:countries` before `:count`).
 */
function makeReplacements(line: string, replace: Replacements): string {
    const entries = Object.entries(replace);
    if (entries.length === 0) {
        return line;
    }

    const values = new Map<string, string>();
    for (const [name, raw] of entries) {
        const value = String(raw);
        values.set(`:${upperFirst(name)}`, upperFirst(value));
        values.set(`:${name.toUpperCase()}`, value.toUpperCase());
        values.set(`:${name}`, value);
    }

    const pattern = new RegExp(
        [...values.keys()]
            .sort((a, b) => b.length - a.length)
            .map((placeholder) => placeholder.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'))
            .join('|'),
        'g',
    );

    return line.replace(pattern, (placeholder) => values.get(placeholder) ?? placeholder);
}

function upperFirst(value: string): string {
    return value.charAt(0).toUpperCase() + value.slice(1);
}

/**
 * Laravel's MessageSelector::choose(): an explicit `{n}` or `[from,to]` form wins; otherwise the form at the
 * locale's plural index, falling back to the first.
 */
function chooseForm(line: string, count: number, locale: string): string {
    const segments = line.split('|');

    for (const segment of segments) {
        const explicit = explicitForm(segment, count);
        if (explicit !== null) {
            return explicit.trim();
        }
    }

    const forms = segments.map((segment) => segment.replace(/^[{[]([-?\d|*,.]*)[}\]]/, ''));
    const index = pluralIndex(locale, count);

    return forms.length === 1 || forms[index] === undefined ? (forms[0] ?? '') : forms[index];
}

function explicitForm(segment: string, count: number): string | null {
    const match = /^[{[]([-?\d|*,.]*)[}\]](.*)$/s.exec(segment);
    if (!match) {
        return null;
    }

    const condition = match[1] ?? '';
    const value = match[2] ?? '';

    if (condition.includes(',')) {
        const [from = '', to = ''] = condition.split(',', 2);

        if (to === '*' && count >= Number(from)) {
            return value;
        }
        if (from === '*' && count <= Number(to)) {
            return value;
        }
        if (count >= Number(from) && count <= Number(to)) {
            return value;
        }
    }

    return Number(condition) === count ? value : null;
}

/**
 * MessageSelector::getPluralIndex() for the app's locales (App\Enums\AppLocale).
 */
function pluralIndex(locale: string, count: number): number {
    switch (locale) {
        case 'zh':
            return 0;
        case 'fr':
            return count === 0 || count === 1 ? 0 : 1;
        case 'ar': {
            const lastTwo = count % 100;
            if (count === 0) return 0;
            if (count === 1) return 1;
            if (count === 2) return 2;
            if (lastTwo >= 3 && lastTwo <= 10) return 3;
            if (lastTwo >= 11 && lastTwo <= 99) return 4;
            return 5;
        }
        default:
            // en, de, es, pt_BR, pt_PT, sw, he
            return count === 1 ? 0 : 1;
    }
}

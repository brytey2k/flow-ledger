import { Combobox, ComboboxButton, ComboboxInput, ComboboxOption, ComboboxOptions } from '@headlessui/react';
import { IconChevronDown, IconX } from '@tabler/icons-react';
import { type ReactNode, useEffect, useState } from 'react';
import { useTranslation } from '@/lib/i18n';

/** A choice as the app's search endpoints return it. */
export interface RemoteOption {
    id: string | number;
    text: string;
}

/** The searches answer only from this many characters, as the Blade Tom Select did. */
const MIN_QUERY = 2;

/**
 * Picks one record found by a server search as the user types, sending its id under `name` (or nothing, when the page
 * takes the choice itself). The search waits for two characters and for the user to pause typing, and drops answers
 * that arrive after a newer question.
 */
export function RemotePicker<T extends RemoteOption>({
    name,
    searchUrl,
    load,
    value,
    onChange,
    placeholder,
    renderOption,
    id,
    invalid,
    required,
    ...aria
}: {
    name?: string;
    /** The search URL for what was typed, answering with a list of choices. */
    searchUrl?: (query: string) => string;
    /** In place of `searchUrl`, for a search that answers in its own shape or reports its failures itself. */
    load?: (query: string, signal: AbortSignal) => Promise<T[]>;
    value: T | null;
    onChange: (value: T | null) => void;
    placeholder: string;
    /** How a result reads in the list; its text by default. */
    renderOption?: (option: T) => ReactNode;
    id?: string;
    invalid?: boolean;
    required?: boolean;
    'aria-describedby'?: string;
}) {
    const { t } = useTranslation();
    const [query, setQuery] = useState('');
    const [results, setResults] = useState<T[]>([]);
    const [loading, setLoading] = useState(false);
    const trimmed = query.trim();

    useEffect(() => {
        if (trimmed.length < MIN_QUERY) {
            setResults([]);
            setLoading(false);
            return;
        }

        const controller = new AbortController();
        setLoading(true);
        const timer = window.setTimeout(() => {
            const search =
                load ??
                ((text: string, signal: AbortSignal): Promise<T[]> =>
                    searchUrl === undefined
                        ? Promise.resolve([])
                        : fetch(searchUrl(text), { headers: { Accept: 'application/json' }, signal })
                              .then((response) => (response.ok ? response.json() : []))
                              .then((items: unknown) => (Array.isArray(items) ? (items as T[]) : [])));

            search(trimmed, controller.signal)
                .then(setResults)
                .catch(() => undefined)
                .finally(() => {
                    if (!controller.signal.aborted) {
                        setLoading(false);
                    }
                });
        }, 300);

        return () => {
            controller.abort();
            window.clearTimeout(timer);
        };
        // The URL builder is usually an inline function, so only the query re-runs the search.
    }, [trimmed]);

    const message = trimmed.length < MIN_QUERY ? placeholder : loading ? t('common.loading') : t('common.no_results_found');

    return (
        <>
            {name && <input type="hidden" name={name} value={value?.id ?? ''} />}
            <Combobox value={value} onChange={onChange} onClose={() => setQuery('')} by="id">
                <div className="relative">
                    <ComboboxInput<T | null>
                        id={id}
                        className="sgh-input pe-14"
                        displayValue={(option) => option?.text ?? ''}
                        onChange={(event) => setQuery(event.target.value)}
                        placeholder={placeholder}
                        aria-invalid={invalid || undefined}
                        aria-required={required || undefined}
                        autoComplete="off"
                        {...aria}
                    />
                    <div className="absolute inset-y-0 end-0 flex items-center gap-1 pe-2 text-muted-foreground">
                        {value && (
                            <button type="button" onClick={() => onChange(null)} aria-label={t('common.clear')} className="hover:text-foreground">
                                <IconX className="size-4" aria-hidden />
                            </button>
                        )}
                        <ComboboxButton>
                            <IconChevronDown className="size-4" aria-hidden />
                        </ComboboxButton>
                    </div>
                </div>
                <ComboboxOptions anchor={{ to: 'bottom start', gap: 4 }} className="sgh-popover max-h-64 w-(--input-width) min-w-48 overflow-y-auto">
                    {results.length === 0 ? (
                        <p className="px-2.5 py-2 text-sm text-muted-foreground">{message}</p>
                    ) : (
                        results.map((option) => (
                            <ComboboxOption
                                key={option.id}
                                value={option}
                                className="sgh-dropdown-item cursor-pointer data-focus:bg-accent data-focus:text-accent-foreground"
                            >
                                {renderOption ? renderOption(option) : <span className="truncate text-sm">{option.text}</span>}
                            </ComboboxOption>
                        ))
                    )}
                </ComboboxOptions>
            </Combobox>
        </>
    );
}

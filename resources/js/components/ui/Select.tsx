import { Combobox, ComboboxButton, ComboboxInput, ComboboxOption, ComboboxOptions } from '@headlessui/react';
import { IconCheck, IconChevronDown, IconX } from '@tabler/icons-react';
import { useLayoutEffect, useMemo, useRef, useState } from 'react';
import { cn } from '@/lib/cn';
import { useTranslation } from '@/lib/i18n';

export interface SelectOption<V extends string | number> {
    value: V;
    label: string;
    disabled?: boolean;
}

interface CommonProps<V extends string | number> {
    options: SelectOption<V>[];
    /** Sent with the form under this name, as a hidden input (several, for a multiple select). */
    name?: string;
    id?: string;
    placeholder?: string;
    disabled?: boolean;
    invalid?: boolean;
    className?: string;
    'aria-describedby'?: string;
    'aria-label'?: string;
}

/**
 * A searchable select: type to narrow the options, as Tom Select does on the Blade pages. Controlled with
 * `value`/`onChange`, or uncontrolled with `defaultValue` inside a <Form>.
 */
export function Select<V extends string | number>({
    options,
    value,
    defaultValue,
    onChange,
    name,
    id,
    placeholder,
    disabled,
    invalid,
    className,
    ...aria
}: CommonProps<V> & {
    value?: V | null;
    defaultValue?: V | null;
    onChange?: (value: V | null) => void;
}) {
    const [query, setQuery] = useState('');
    const filtered = useFiltered(options, query);
    const labels = useMemo(() => new Map(options.map((option) => [option.value, option.label])), [options]);
    const inputRef = useDescribedBy(aria['aria-describedby']);

    return (
        <Combobox<V | null>
            value={value}
            defaultValue={defaultValue}
            onChange={(next) => onChange?.(next)}
            name={name}
            disabled={disabled}
            onClose={() => setQuery('')}
            immediate
        >
            <div className={cn('relative', className)}>
                <ComboboxInput<V | null>
                    ref={inputRef}
                    id={id}
                    className="sgh-input pe-8"
                    displayValue={(selected) => (selected === null || selected === undefined ? '' : (labels.get(selected) ?? ''))}
                    onChange={(event) => setQuery(event.target.value)}
                    placeholder={placeholder}
                    aria-invalid={invalid || undefined}
                    autoComplete="off"
                    {...aria}
                />
                <ComboboxButton className="absolute inset-y-0 end-0 flex items-center pe-2 text-muted-foreground">
                    <IconChevronDown className="size-4 transition-transform data-open:rotate-180" aria-hidden />
                </ComboboxButton>
            </div>
            <Options options={filtered} />
        </Combobox>
    );
}

/**
 * A searchable select that takes several values, shown as removable chips.
 */
export function MultiSelect<V extends string | number>({
    options,
    value,
    defaultValue,
    onChange,
    name,
    id,
    placeholder,
    disabled,
    invalid,
    className,
    ...aria
}: CommonProps<V> & {
    value?: V[];
    defaultValue?: V[];
    onChange?: (value: V[]) => void;
}) {
    const { t } = useTranslation();
    const [query, setQuery] = useState('');
    const [ownValue, setOwnValue] = useState<V[]>(defaultValue ?? []);
    const selected = value ?? ownValue;
    const filtered = useFiltered(options, query);
    const labels = useMemo(() => new Map(options.map((option) => [option.value, option.label])), [options]);
    const inputRef = useDescribedBy(aria['aria-describedby']);

    const change = (next: V[]) => {
        setOwnValue(next);
        onChange?.(next);
    };

    return (
        <Combobox<V[], true> value={selected} onChange={change} name={name} disabled={disabled} onClose={() => setQuery('')} multiple immediate>
            <div
                className={cn('sgh-input relative flex flex-wrap items-center gap-1 py-1.5 pe-8', className)}
                aria-invalid={invalid || undefined}
            >
                {selected.map((item) => (
                    <span
                        key={item}
                        className="inline-flex items-center gap-1 rounded-[calc(var(--radius)-2px)] bg-primary px-2 py-0.5 text-[0.8125rem] text-primary-foreground"
                    >
                        {labels.get(item) ?? item}
                        <button
                            type="button"
                            className="opacity-80 hover:opacity-100"
                            onClick={() => change(selected.filter((other) => other !== item))}
                            aria-label={`${t('common.remove')}: ${labels.get(item) ?? String(item)}`}
                            disabled={disabled}
                        >
                            <IconX className="size-3" aria-hidden />
                        </button>
                    </span>
                ))}
                <ComboboxInput
                    ref={inputRef}
                    id={id}
                    className="min-w-16 flex-1 border-0 bg-transparent p-0.5 text-sm outline-none focus:ring-0"
                    onChange={(event) => setQuery(event.target.value)}
                    placeholder={selected.length === 0 ? placeholder : undefined}
                    aria-invalid={invalid || undefined}
                    autoComplete="off"
                    {...aria}
                />
                <ComboboxButton className="absolute inset-y-0 end-0 flex items-center pe-2 text-muted-foreground">
                    <IconChevronDown className="size-4" aria-hidden />
                </ComboboxButton>
            </div>
            <Options options={filtered} />
        </Combobox>
    );
}

function Options<V extends string | number>({ options }: { options: SelectOption<V>[] }) {
    const { t } = useTranslation();

    return (
        <ComboboxOptions anchor={{ to: 'bottom start', gap: 4 }} className="sgh-popover max-h-64 w-(--input-width) min-w-48 overflow-y-auto empty:invisible">
            {options.length === 0 ? (
                <p className="px-2.5 py-2 text-sm text-muted-foreground">{t('common.no_results_found')}</p>
            ) : (
                options.map((option) => (
                    <ComboboxOption
                        key={option.value}
                        value={option.value}
                        disabled={option.disabled}
                        className="group sgh-dropdown-item cursor-pointer data-disabled:cursor-not-allowed data-disabled:opacity-50 data-focus:bg-accent data-focus:text-accent-foreground"
                    >
                        <span className="flex-1 truncate">{option.label}</span>
                        <IconCheck className="invisible size-4 shrink-0 group-data-selected:visible" aria-hidden />
                    </ComboboxOption>
                ))
            )}
        </ComboboxOptions>
    );
}

function useFiltered<V extends string | number>(options: SelectOption<V>[], query: string): SelectOption<V>[] {
    return useMemo(() => {
        const needle = query.trim().toLocaleLowerCase();

        return needle === '' ? options : options.filter((option) => option.label.toLocaleLowerCase().includes(needle));
    }, [options, query]);
}

/**
 * Headless UI's ComboboxInput sets `aria-describedby` itself (from a Headless <Description>, which these don't use),
 * dropping the one <Field> passes for its hint and error. Put it back after every render.
 */
function useDescribedBy(describedBy: string | undefined) {
    const ref = useRef<HTMLInputElement>(null);

    useLayoutEffect(() => {
        const input = ref.current;
        if (!input) {
            return;
        }

        if (describedBy) {
            input.setAttribute('aria-describedby', describedBy);
        } else {
            input.removeAttribute('aria-describedby');
        }
    });

    return ref;
}

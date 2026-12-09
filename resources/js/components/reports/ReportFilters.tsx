import { Form, Link } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { useTranslation } from '@/lib/i18n';
import type { OptionData } from '@/generated/data';

/**
 * The filter card at the top of a report: a GET form back to the report, so the filters land in the URL, with its
 * fields in a row and Apply (and, where the Blade page had one, Reset) at the end.
 */
export function ReportFilters({
    action,
    resetHref,
    buttonOrder = 'primary-first',
    children,
}: {
    action: string;
    /** Where Reset goes (the report without filters); no Reset link when left out. */
    resetHref?: string;
    /** The class order of the Apply button, as each Blade page wrote it. */
    buttonOrder?: 'primary-first' | 'size-first';
    children: ReactNode;
}) {
    const { t } = useTranslation();

    return (
        <div className="sgh-card p-5">
            <Form action={action} method="get" options={{ preserveScroll: true }} className="flex flex-wrap gap-4 items-end">
                {children}
                <button type="submit" className={buttonOrder === 'primary-first' ? 'sgh-btn sgh-btn-primary sgh-btn-sm' : 'sgh-btn sgh-btn-sm sgh-btn-primary'}>
                    {t('reports.apply')}
                </button>
                {resetHref && (
                    <Link href={resetHref} className="sgh-btn sgh-btn-sm sgh-btn-light">
                        {t('reports.reset')}
                    </Link>
                )}
            </Form>
        </div>
    );
}

/**
 * A labelled filter field.
 */
export function FilterField({ id, label, children }: { id: string; label: string; children: ReactNode }) {
    return (
        <div className="flex flex-col gap-1.5">
            <label htmlFor={id} className="text-xs font-medium text-secondary-foreground">
                {label}
            </label>
            {children}
        </div>
    );
}

/**
 * The From and To date filters.
 */
export function DateRangeFilters({
    dateFrom,
    dateTo,
    fromLabel,
    toLabel,
}: {
    dateFrom: string;
    dateTo: string;
    fromLabel?: string;
    toLabel?: string;
}) {
    const { t } = useTranslation();

    return (
        <>
            <FilterField id="date_from" label={fromLabel ?? t('reports.filters.from')}>
                <input id="date_from" type="date" name="date_from" defaultValue={dateFrom} className="sgh-input sgh-input-sm" />
            </FilterField>
            <FilterField id="date_to" label={toLabel ?? t('reports.filters.to')}>
                <input id="date_to" type="date" name="date_to" defaultValue={dateTo} className="sgh-input sgh-input-sm" />
            </FilterField>
        </>
    );
}

/**
 * A select filter: a blank "all" choice, then the options.
 */
export function SelectFilter({
    name,
    label,
    value,
    allLabel,
    options,
}: {
    name: string;
    label: string;
    value: string | null;
    /** The blank choice's label; no blank choice when left out. */
    allLabel?: string;
    options: OptionData[];
}) {
    return (
        <FilterField id={name} label={label}>
            <select id={name} name={name} defaultValue={value ?? ''} className="sgh-select sgh-select-sm">
                {allLabel !== undefined && <option value="">{allLabel}</option>}
                {options.map((option) => (
                    <option key={option.value} value={option.value}>
                        {option.label}
                    </option>
                ))}
            </select>
        </FilterField>
    );
}

/**
 * The Branch filter, with "All Branches" first.
 */
export function BranchFilter({ branches, branchId }: { branches: OptionData[]; branchId: string | null }) {
    const { t } = useTranslation();

    return <SelectFilter name="branch_id" label={t('reports.filters.branch')} value={branchId} allLabel={t('reports.filters.all_branches')} options={branches} />;
}

/**
 * The request Type filter (advance or expense). `allLabel` is the blank choice ("All" or "All Types").
 */
export function TypeFilter({ type, allLabel }: { type: string | null; allLabel?: string }) {
    const { t } = useTranslation();

    return (
        <SelectFilter
            name="type"
            label={t('reports.filters.type')}
            value={type}
            allLabel={allLabel ?? t('reports.filters.all')}
            options={[
                { value: 'advance', label: t('reports.types.advance') },
                { value: 'expense', label: t('reports.types.expense') },
            ]}
        />
    );
}

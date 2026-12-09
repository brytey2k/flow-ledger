import { IconInfoSquareRoundedFilled, IconPlusFilled, IconTrashFilled } from '@tabler/icons-react';
import { type ReactNode, useRef, useState } from 'react';
import { cn } from '@/lib/cn';
import { useTranslation } from '@/lib/i18n';
import type { OptionData, RetirementAdvanceData } from '@/generated/data';

/**
 * One expenditure row being filled in. `key` only tells React the rows apart; `added` marks a row added with "Add item"
 * since the page (or its last failed save) drew the rows, which the create page lays out slightly differently, as the
 * Blade page's row template did.
 */
export type ExpenditureRow = { key: number; added: boolean; description: string; costCodeId: string; amount: string; receiptNumber: string };

export type ExpenditureRowValues = Omit<ExpenditureRow, 'key' | 'added'>;

/** A blank row, as "Add item" adds it. */
const BLANK_ROW: ExpenditureRowValues = { description: '', costCodeId: '', amount: '', receiptNumber: '' };

/**
 * The retirement form's expenditure rows and its "nothing was spent" switch, shared by the items card and the summary
 * card so the summary's totals follow the rows as they are typed.
 */
export function useExpenditureRows(initialRows: ExpenditureRowValues[], initialNoSpend: boolean) {
    const nextKey = useRef(initialRows.length);
    const [rows, setRows] = useState<ExpenditureRow[]>(() => initialRows.map((row, index) => ({ ...row, key: index, added: false })));
    const [noSpend, setNoSpend] = useState(initialNoSpend);

    return {
        rows,
        noSpend,
        setNoSpend,
        add: () => setRows((current) => [...current, { ...BLANK_ROW, key: nextKey.current++, added: true }]),
        /** After a failed save the page draws every row afresh, so none counts as added any more. */
        settle: () => setRows((current) => current.map((row) => (row.added ? { ...row, added: false } : row))),
        remove: (key: number) => setRows((current) => current.filter((row) => row.key !== key)),
        change: (key: number, field: keyof ExpenditureRowValues, value: string) =>
            setRows((current) => current.map((row) => (row.key === key ? { ...row, [field]: value } : row))),
    };
}

export type ExpenditureRows = ReturnType<typeof useExpenditureRows>;

/** A blank first row, as the create form opens with. */
export const NEW_ROWS: ExpenditureRowValues[] = [BLANK_ROW];

/**
 * The column classes of a row: the create page lays its rows out as a flex row, the edit page on a 12-column grid.
 */
const ROW_LAYOUTS = {
    flex: {
        row: 'item-row flex flex-col gap-3 rounded-lg border border-border p-4 lg:flex-row lg:items-start',
        description: 'min-w-0 flex-1',
        costCode: 'min-w-0 flex-1',
        amount: 'shrink-0 lg:w-36',
        receipt: 'shrink-0 lg:w-36',
        remove: 'flex shrink-0 items-start justify-end pt-7',
        removeAdded: 'flex shrink-0 items-end justify-end',
    },
    grid: {
        row: 'item-row relative grid grid-cols-1 gap-3 rounded-lg border border-border p-4 sm:grid-cols-12',
        description: 'sm:col-span-4',
        costCode: 'sm:col-span-3',
        amount: 'sm:col-span-2',
        receipt: 'sm:col-span-2',
        remove: 'flex items-start justify-end pt-7 sm:col-span-1',
        removeAdded: 'flex items-start justify-end pt-7 sm:col-span-1',
    },
} as const;

/**
 * The "Expenditure Items" card: the "I did not spend any of this advance" switch, then a row per line with its
 * description, cost code, amount and receipt number. While the switch is on the rows are hidden and disabled, so
 * none is sent.
 */
export function ExpenditureItemsCard({
    items,
    costCodes,
    errors,
    layout,
}: {
    items: ExpenditureRows;
    costCodes: OptionData[];
    errors: Record<string, string>;
    layout: keyof typeof ROW_LAYOUTS;
}) {
    const { t } = useTranslation();
    const classes = ROW_LAYOUTS[layout];
    const disabled = items.noSpend;

    return (
        <div className="sgh-card">
            <div className="sgh-card-header">
                <h3 className="sgh-card-title">{t('retirements.fields.expenditure_items')}</h3>
            </div>
            <div className="sgh-card-content p-5 lg:p-7.5 lg:pt-4">
                <div className="sgh-alert sgh-alert-warning mb-4">
                    <span className="sgh-alert-icon">
                        <IconInfoSquareRoundedFilled className="text-xl" aria-hidden />
                    </span>
                    <div className="sgh-alert-content">
                        <div className="sgh-alert-title">{t('retirements.fields.no_spend_warning')}</div>
                        <label className="mt-3 inline-flex items-center gap-2 text-sm font-medium">
                            <input type="hidden" name="did_not_spend_money" value={items.noSpend ? '1' : '0'} />
                            <input
                                id="did-not-spend-money"
                                type="checkbox"
                                value="1"
                                className="sgh-checkbox"
                                checked={items.noSpend}
                                onChange={(event) => items.setNoSpend(event.target.checked)}
                            />
                            <span>{t('retirements.fields.did_not_spend_money')}</span>
                        </label>
                    </div>
                </div>

                {errors.items && <p className="mb-3 text-sm text-destructive">{errors.items}</p>}

                <div id="no-spend-note" className={cn('mb-4 rounded-lg border border-warning/30 bg-warning/10 p-4 text-sm text-warning', !items.noSpend && 'hidden')}>
                    {t('retirements.fields.no_spend_note')}
                </div>

                <div id="items-section" className={cn(items.noSpend && 'hidden')}>
                    <div id="items-container" className="flex flex-col gap-4">
                        {items.rows.map((row, index) => {
                            const error = (field: string): string | undefined => errors[`items.${index}.${field}`];

                            return (
                                <div key={row.key} className={classes.row}>
                                    <div className={classes.description}>
                                        <label className="sgh-form-label mb-1.5 block text-sm">
                                            {t('common.columns.description')} <span className="text-destructive">*</span>
                                        </label>
                                        <input
                                            type="text"
                                            name={`items[${index}][description]`}
                                            className="sgh-input w-full"
                                            value={row.description}
                                            onChange={(event) => items.change(row.key, 'description', event.target.value)}
                                            placeholder={t('retirements.fields.what_purchased')}
                                            aria-invalid={error('description') ? true : undefined}
                                            disabled={disabled}
                                        />
                                        <RowError message={error('description')} />
                                    </div>
                                    <div className={classes.costCode}>
                                        <label className="sgh-form-label mb-1.5 block text-sm">
                                            {t('retirements.fields.cost_code')} <span className="text-destructive">*</span>
                                        </label>
                                        <select
                                            name={`items[${index}][cost_code_id]`}
                                            className="sgh-select w-full"
                                            value={row.costCodeId}
                                            onChange={(event) => items.change(row.key, 'costCodeId', event.target.value)}
                                            aria-invalid={error('cost_code_id') ? true : undefined}
                                            disabled={disabled}
                                        >
                                            <option value="">{t('retirements.fields.select')}</option>
                                            {costCodes.map((code) => (
                                                <option key={code.value} value={code.value}>
                                                    {code.label}
                                                </option>
                                            ))}
                                        </select>
                                        <RowError message={error('cost_code_id')} />
                                    </div>
                                    <div className={classes.amount}>
                                        <label className="sgh-form-label mb-1.5 block text-sm">
                                            {t('retirements.fields.amount')} <span className="text-destructive">*</span>
                                        </label>
                                        <input
                                            type="number"
                                            name={`items[${index}][amount]`}
                                            className="sgh-input item-amount w-full"
                                            value={row.amount}
                                            onChange={(event) => items.change(row.key, 'amount', event.target.value)}
                                            step="0.01"
                                            min="0.01"
                                            placeholder="0.00"
                                            aria-invalid={error('amount') ? true : undefined}
                                            disabled={disabled}
                                        />
                                        <RowError message={error('amount')} />
                                    </div>
                                    <div className={classes.receipt}>
                                        <label className="sgh-form-label mb-1.5 block text-sm">{t('retirements.fields.receipt_no')}</label>
                                        <input
                                            type="text"
                                            name={`items[${index}][receipt_number]`}
                                            className="sgh-input w-full"
                                            value={row.receiptNumber}
                                            onChange={(event) => items.change(row.key, 'receiptNumber', event.target.value)}
                                            placeholder={t('common.optional')}
                                            aria-invalid={error('receipt_number') ? true : undefined}
                                            disabled={disabled}
                                        />
                                        <RowError message={error('receipt_number')} />
                                    </div>
                                    <div className={row.added ? classes.removeAdded : classes.remove}>
                                        <button
                                            type="button"
                                            className="remove-item sgh-btn sgh-btn-sm sgh-btn-icon sgh-btn-danger sgh-btn-outline"
                                            title={t('retirements.buttons.remove_item')}
                                            aria-label={t('retirements.buttons.remove_item')}
                                            onClick={() => items.remove(row.key)}
                                            disabled={disabled}
                                        >
                                            <IconTrashFilled aria-hidden />
                                        </button>
                                    </div>
                                </div>
                            );
                        })}
                    </div>

                    <button
                        type="button"
                        id="add-item"
                        className={cn('sgh-btn sgh-btn-sm sgh-btn-outline mt-4', disabled && 'cursor-not-allowed opacity-50')}
                        onClick={items.add}
                        disabled={disabled}
                    >
                        <IconPlusFilled aria-hidden />
                        {t('common.add_item')}
                    </button>
                </div>
            </div>
        </div>
    );
}

function RowError({ message }: { message?: string }) {
    return message ? <p className="mt-1 text-xs text-destructive">{message}</p> : null;
}

/**
 * The "Notes" card's textarea, with its error.
 */
export function NotesField({ defaultValue, error }: { defaultValue: string; error?: string }) {
    const { t } = useTranslation();

    return (
        <>
            <textarea
                name="notes"
                rows={3}
                className="sgh-textarea w-full"
                placeholder={t('retirements.fields.notes_placeholder')}
                aria-invalid={error ? 'true' : 'false'}
                defaultValue={defaultValue}
            />
            {error && <p className="mt-1 text-sm text-destructive">{error}</p>}
        </>
    );
}

/**
 * The summary card's body: the advance, what the rows add up to, and the difference with what it means, worked out as
 * the rows are typed (in the plain "1234.50" form the Blade page's script printed), then the buttons.
 */
export function RetirementTotals({ advance, items, children }: { advance: RetirementAdvanceData; items: ExpenditureRows; children: ReactNode }) {
    const { t } = useTranslation();
    const symbol = advance.currencySymbol;
    const total = items.noSpend ? 0 : items.rows.reduce((sum, row) => sum + (parseFloat(row.amount) || 0), 0);
    const difference = total - advance.totalAmountValue;

    let differenceText: string;
    let differenceLabel: string;
    let differenceClass: string;

    if (Math.abs(difference) < 0.005) {
        differenceText = `${symbol} 0.00`;
        differenceLabel = t('retirements.difference.nil');
        differenceClass = 'text-success';
    } else if (difference > 0) {
        differenceText = `${symbol} ${difference.toFixed(2)}`;
        differenceLabel = t('retirements.difference.pay_to_staff');
        differenceClass = 'text-warning';
    } else {
        differenceText = `${symbol} ${Math.abs(difference).toFixed(2)}`;
        differenceLabel = t('retirements.difference.refund');
        differenceClass = 'text-destructive';
    }

    return (
        <div className="sgh-card-content flex flex-col gap-4 p-5">
            <div className="flex justify-between text-sm">
                <span className="text-secondary-foreground">{t('retirements.fields.advance_amount')}</span>
                <span className="font-medium text-mono">
                    {symbol} {advance.totalAmount}
                </span>
            </div>
            <div className="flex justify-between text-sm">
                <span className="text-secondary-foreground">{t('retirements.fields.total_expended')}</span>
                <span className="font-medium text-mono" id="total-expended">
                    {symbol} {total.toFixed(2)}
                </span>
            </div>
            <hr className="border-border" />
            <div className="flex justify-between text-sm">
                <span className="text-secondary-foreground">{t('retirements.fields.difference')}</span>
                <span className={cn('font-semibold text-mono', differenceClass)} id="difference-display">
                    {differenceText}
                </span>
            </div>
            <div className="text-xs text-secondary-foreground" id="difference-label">
                {differenceLabel}
            </div>
            {children}
        </div>
    );
}

/**
 * The "Advance Summary" card: who the advance went to, at which branch, and how much.
 */
export function AdvanceSummaryCard({ advance }: { advance: RetirementAdvanceData }) {
    const { t } = useTranslation();

    return (
        <div className="sgh-card">
            <div className="sgh-card-header">
                <h3 className="sgh-card-title">{t('retirements.fields.advance_summary')}</h3>
            </div>
            <div className="sgh-card-content p-5">
                <dl className="grid grid-cols-2 gap-4 sm:grid-cols-3">
                    <div>
                        <dt className="mb-1 text-xs font-medium text-secondary-foreground uppercase">{t('common.columns.staff')}</dt>
                        <dd className="text-sm font-medium text-mono">{advance.staffName ?? '—'}</dd>
                    </div>
                    <div>
                        <dt className="mb-1 text-xs font-medium text-secondary-foreground uppercase">{t('common.columns.branch')}</dt>
                        <dd className="text-sm text-foreground">{advance.branchName ?? '—'}</dd>
                    </div>
                    <div>
                        <dt className="mb-1 text-xs font-medium text-secondary-foreground uppercase">{t('retirements.fields.advance_amount')}</dt>
                        <dd className="text-lg font-semibold text-mono">
                            {advance.currencySymbol} {advance.totalAmount}
                        </dd>
                    </div>
                </dl>
            </div>
        </div>
    );
}

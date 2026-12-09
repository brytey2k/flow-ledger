import { Form, Link } from '@inertiajs/react';
import { IconCurrencyDollar, IconInfoCircleFilled, IconPlusFilled, IconTrashFilled, IconUserFilled } from '@tabler/icons-react';
import { type ReactNode, useRef, useState } from 'react';
import { useTranslation } from '@/lib/i18n';
import type { OptionData, PaymentRequestFormItemData, PaymentRequestRequesterData } from '@/generated/data';

/** A line item row of the form: its key, what it starts with, and whether it was added after the page loaded. */
type Row = {
    key: number;
    item: PaymentRequestFormItemData;
    added: boolean;
    amount: string;
};

const BLANK_ITEM: PaymentRequestFormItemData = {
    description: '',
    amount: '',
    costCodeId: null,
    receiptNumber: null,
};

/**
 * The payment request form, for making a request or changing one: the request's details and its line items, which can
 * be added and removed, with the running total. Expense requests also ask each item's cost code and receipt number.
 * The type is chosen only when making the request (`typeField`); after that it is fixed (`type`).
 */
export function PaymentRequestForm({
    action,
    type,
    typeField,
    requester,
    currency,
    notes,
    items,
    costCodes,
    submitLabel,
    submitIcon,
    cancelHref,
}: {
    action: { url: string; method: 'post' | 'put' };
    /** The request's type; null while it is still to be chosen. */
    type: string | null;
    /** The type's box: a select when making the request, the fixed type otherwise. Gets the chosen type's setter. */
    typeField: (props: { error?: string; onChange: (type: string) => void }) => ReactNode;
    requester: PaymentRequestRequesterData;
    currency: string;
    notes: string | null;
    items: PaymentRequestFormItemData[];
    costCodes: OptionData[];
    submitLabel: string;
    submitIcon: ReactNode;
    cancelHref: string | { url: string; method: 'get' };
}) {
    const { t } = useTranslation();
    const [chosenType, setChosenType] = useState(type ?? '');
    const nextKey = useRef(Math.max(items.length, 1));
    const [rows, setRows] = useState<Row[]>(() =>
        (items.length > 0 ? items : [BLANK_ITEM]).map((item, index) => ({
            key: index,
            item,
            added: false,
            amount: item.amount,
        })),
    );
    const isExpense = chosenType === 'expense';
    const total = rows.reduce((sum, row) => sum + (parseFloat(row.amount) || 0), 0);

    const addRow = () => {
        setRows((current) => [
            ...current,
            {
                key: nextKey.current++,
                item: BLANK_ITEM,
                added: true,
                amount: '',
            },
        ]);
    };

    const removeRow = (key: number) => {
        setRows((current) => current.filter((row) => row.key !== key));
    };

    const setAmount = (key: number, amount: string) => {
        setRows((current) => current.map((row) => (row.key === key ? { ...row, amount } : row)));
    };

    const itemLabel = 'sgh-form-label block mb-1 text-xs text-secondary-foreground';

    return (
        <div className="sgh-container-fixed">
            <Form action={action} id="request-form" disableWhileProcessing>
                {({ errors, processing }) => (
                    <div className="grid gap-5 lg:gap-7.5">
                        <div className="sgh-card">
                            <div className="sgh-card-header">
                                <h3 className="sgh-card-title">{t('payment_requests.details_card')}</h3>
                            </div>
                            <div className="sgh-card-content p-5 lg:p-7.5 lg:pt-4">
                                <div className="grid grid-cols-1 gap-5 lg:grid-cols-3">
                                    <div>
                                        {typeField({
                                            error: errors.type,
                                            onChange: setChosenType,
                                        })}
                                    </div>

                                    <div>
                                        <label className="sgh-form-label mb-2 block">{t('payment_requests.fields.submitting_as')}</label>
                                        <div className="sgh-input flex w-full items-center gap-3 rounded-md bg-muted/40 px-4 py-3">
                                            <IconUserFilled className="text-secondary-foreground" aria-hidden />
                                            <div>
                                                <span className="font-medium text-mono">{requester.name}</span>{' '}
                                                <span className="text-secondary-foreground">{` · ${requester.departmentName ?? ''}`}</span>{' '}
                                                <span className="text-secondary-foreground">{` · ${requester.branchName ?? ''}`}</span>
                                            </div>
                                        </div>
                                    </div>

                                    <div>
                                        <label className="sgh-form-label mb-2 block">{t('payment_requests.fields.currency')}</label>
                                        <div className="sgh-input flex w-full items-center gap-3 rounded-md bg-muted/40 px-4 py-3">
                                            <IconCurrencyDollar className="text-secondary-foreground" aria-hidden />
                                            <span className="font-medium text-mono">{currency}</span>
                                        </div>
                                    </div>

                                    <div className="lg:col-span-3">
                                        <label className="sgh-form-label mb-2 block" htmlFor="notes">
                                            {t('payment_requests.fields.notes')}
                                        </label>
                                        <textarea
                                            id="notes"
                                            name="notes"
                                            rows={3}
                                            className="sgh-textarea w-full"
                                            placeholder={t('payment_requests.form.notes_placeholder')}
                                            defaultValue={notes ?? ''}
                                            aria-invalid={errors.notes ? true : false}
                                        />
                                        {errors.notes && <p className="mt-1 text-sm text-destructive">{errors.notes}</p>}
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div className="sgh-card">
                            <div className="sgh-card-header">
                                <h3 className="sgh-card-title">{t('payment_requests.fields.line_items')}</h3>
                                <span className="text-sm text-secondary-foreground">{t('payment_requests.fields.line_items_hint')}</span>
                            </div>
                            <div className="sgh-card-content p-5 lg:p-7.5 lg:pt-4">
                                {errors.items && (
                                    <div className="sgh-alert sgh-alert-danger mb-4">
                                        <IconInfoCircleFilled aria-hidden />
                                        {errors.items}
                                    </div>
                                )}

                                <div id="items-container" className="flex flex-col gap-4">
                                    {rows.map((row, index) => {
                                        const error = (field: string): string | undefined => errors[`items.${index}.${field}`];

                                        return (
                                            <div key={row.key} className="item-row flex flex-col gap-3 rounded-lg border border-border p-4">
                                                <div className="flex items-start gap-3">
                                                    <div className="min-w-0 flex-1">
                                                        <label className={itemLabel}>{`${t('common.columns.description')} *`}</label>
                                                        <input
                                                            type="text"
                                                            name={`items[${index}][description]`}
                                                            defaultValue={row.item.description}
                                                            className="sgh-input w-full"
                                                            placeholder={t(
                                                                row.added
                                                                    ? 'payment_requests.form.description_placeholder_more'
                                                                    : 'payment_requests.form.description_placeholder',
                                                            )}
                                                            required
                                                            aria-invalid={error('description') ? true : false}
                                                        />
                                                        {error('description') && (
                                                            <p className="mt-1 text-sm text-destructive">{error('description')}</p>
                                                        )}
                                                    </div>
                                                    <div className="w-44 shrink-0">
                                                        <label className={itemLabel}>{`${t('common.columns.amount')} *`}</label>
                                                        <input
                                                            type="number"
                                                            name={`items[${index}][amount]`}
                                                            defaultValue={row.item.amount}
                                                            className="sgh-input amount-input w-full"
                                                            placeholder="0.00"
                                                            step="0.01"
                                                            min="0.01"
                                                            required
                                                            onInput={(event) => setAmount(row.key, event.currentTarget.value)}
                                                            aria-invalid={error('amount') ? true : false}
                                                        />
                                                        {error('amount') && <p className="mt-1 text-sm text-destructive">{error('amount')}</p>}
                                                    </div>
                                                    <div className="mt-5 shrink-0">
                                                        {index > 0 ? (
                                                            <button
                                                                type="button"
                                                                className="sgh-btn sgh-btn-icon sgh-btn-sm sgh-btn-danger remove-item-btn"
                                                                onClick={() => removeRow(row.key)}
                                                                title={t('payment_requests.form.remove_item')}
                                                                aria-label={t('payment_requests.form.remove_item')}
                                                            >
                                                                <IconTrashFilled aria-hidden />
                                                            </button>
                                                        ) : (
                                                            <div className="w-9" />
                                                        )}
                                                    </div>
                                                </div>
                                                <div
                                                    className="expense-fields grid grid-cols-1 gap-3 lg:grid-cols-2"
                                                    style={
                                                        isExpense
                                                            ? undefined
                                                            : {
                                                                  display: 'none',
                                                              }
                                                    }
                                                >
                                                    <div>
                                                        <label className={itemLabel}>{`${t('payment_requests.fields.cost_code')} *`}</label>
                                                        <select
                                                            name={`items[${index}][cost_code_id]`}
                                                            className="sgh-select w-full"
                                                            defaultValue={row.item.costCodeId?.toString() ?? ''}
                                                            aria-invalid={error('cost_code_id') ? true : false}
                                                        >
                                                            <option value="">{t('payment_requests.fields.select')}</option>
                                                            {costCodes.map((costCode) => (
                                                                <option key={costCode.value} value={costCode.value}>
                                                                    {costCode.label}
                                                                </option>
                                                            ))}
                                                        </select>
                                                        {error('cost_code_id') && (
                                                            <p className="mt-1 text-sm text-destructive">{error('cost_code_id')}</p>
                                                        )}
                                                    </div>
                                                    <div>
                                                        <label className={itemLabel}>{t('payment_requests.fields.receipt_number')}</label>
                                                        <input
                                                            type="text"
                                                            name={`items[${index}][receipt_number]`}
                                                            defaultValue={row.item.receiptNumber ?? ''}
                                                            className="sgh-input w-full"
                                                            placeholder={t('payment_requests.form.receipt_placeholder')}
                                                            aria-invalid={error('receipt_number') ? true : undefined}
                                                        />
                                                        {error('receipt_number') && (
                                                            <p className="mt-1 text-sm text-destructive">{error('receipt_number')}</p>
                                                        )}
                                                    </div>
                                                </div>
                                            </div>
                                        );
                                    })}
                                </div>

                                <div className="mt-5 flex items-center justify-between border-t border-border pt-4">
                                    <button type="button" className="sgh-btn sgh-btn-sm sgh-btn-outline" onClick={addRow}>
                                        <IconPlusFilled aria-hidden />
                                        {t('common.add_item')}
                                    </button>
                                    <div className="flex items-center gap-3">
                                        <span className="text-sm text-secondary-foreground">{`${t('common.total')}:`}</span>
                                        <span className="text-lg font-semibold text-mono" id="total-display">
                                            {total.toFixed(2)}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div className="flex items-center gap-2.5 pb-7.5">
                            <button type="submit" className="sgh-btn sgh-btn-primary" disabled={processing}>
                                {submitIcon}
                                {submitLabel}
                            </button>
                            <Link className="sgh-btn sgh-btn-light" href={cancelHref}>
                                {t('common.cancel')}
                            </Link>
                        </div>
                    </div>
                )}
            </Form>
        </div>
    );
}

import { Form, Link } from '@inertiajs/react';
import { IconArrowLeft } from '@tabler/icons-react';
import type { ReactNode } from 'react';
import { cn } from '@/lib/cn';
import { useTranslation } from '@/lib/i18n';
import { index } from '@/routes/currency/denominations';
import type { CurrencyData, CurrencyDenominationData, OptionData } from '@/generated/data';

/**
 * The denomination form, for adding one to a currency or changing one. Only an existing denomination has a sort order
 * to change; a new one goes to the end.
 */
export function DenominationForm({
    action,
    currency,
    denomination,
    types,
    submitLabel,
}: {
    action: { url: string; method: 'post' | 'put' };
    currency: CurrencyData;
    denomination?: CurrencyDenominationData;
    types: OptionData[];
    submitLabel: string;
}) {
    const { t } = useTranslation();

    return (
        <Form action={action} className="flex flex-col gap-5" disableWhileProcessing>
            {({ errors, processing }) => (
                <>
                    <FormRow id="label" label={t('cash_count.denominations.labels.label')} error={errors.label} required>
                        <input
                            type="text"
                            id="label"
                            name="label"
                            defaultValue={denomination?.label ?? ''}
                            className={cn('sgh-input', errors.label && 'border-danger')}
                            placeholder={t('cash_count.denominations.placeholders.label')}
                            aria-invalid={errors.label ? true : undefined}
                        />
                    </FormRow>

                    <FormRow id="value" label={`${t('cash_count.denominations.labels.value')} (${currency.symbol})`} error={errors.value} required>
                        <input
                            type="number"
                            id="value"
                            name="value"
                            defaultValue={denomination?.value ?? ''}
                            step="0.0001"
                            min="0.001"
                            className={cn('sgh-input', errors.value && 'border-danger')}
                            placeholder={denomination ? undefined : t('cash_count.denominations.placeholders.value')}
                            aria-invalid={errors.value ? true : undefined}
                        />
                    </FormRow>

                    <FormRow id="type" label={t('cash_count.denominations.labels.type')} error={errors.type} required>
                        <select
                            id="type"
                            name="type"
                            defaultValue={denomination?.type ?? 'note'}
                            className={cn('sgh-select', errors.type && 'border-danger')}
                            aria-invalid={errors.type ? true : undefined}
                        >
                            {types.map((type) => (
                                <option key={type.value} value={type.value}>
                                    {type.label}
                                </option>
                            ))}
                        </select>
                    </FormRow>

                    {denomination && (
                        <FormRow id="sort_order" label={t('cash_count.denominations.labels.sort_order')} error={errors.sort_order}>
                            <input
                                type="number"
                                id="sort_order"
                                name="sort_order"
                                defaultValue={denomination.sortOrder}
                                step="1"
                                min="0"
                                className={cn('sgh-input', errors.sort_order && 'border-danger')}
                                aria-invalid={errors.sort_order ? true : undefined}
                            />
                        </FormRow>
                    )}

                    <div className="flex items-center gap-2.5 pt-2">
                        <button type="submit" className="sgh-btn sgh-btn-primary" disabled={processing}>
                            {submitLabel}
                        </button>
                        <Link href={index(currency)} className="sgh-btn sgh-btn-light">
                            {t('common.cancel')}
                        </Link>
                    </div>
                </>
            )}
        </Form>
    );
}

function FormRow({ id, label, error, required = false, children }: { id: string; label: string; error?: string; required?: boolean; children: ReactNode }) {
    return (
        <div className="flex flex-col gap-1.5">
            <label className="text-sm font-medium text-foreground" htmlFor={id}>
                {label}
                {required && (
                    <>
                        {' '}
                        <span className="text-danger">*</span>
                    </>
                )}
            </label>
            {children}
            {error && <p className="text-sm text-danger">{error}</p>}
        </div>
    );
}

/**
 * The page around the denomination form: its header, with the way back to the currency's denominations, and the card.
 */
export function DenominationFormPage({ title, cardTitle, currency, children }: { title: string; cardTitle: string; currency: CurrencyData; children: ReactNode }) {
    const { t } = useTranslation();

    return (
        <>
            <div className="sgh-container-fixed">
                <div className="flex flex-wrap items-center justify-between gap-5 pb-7.5 lg:items-end">
                    <div className="flex flex-col justify-center gap-2">
                        <h1 className="text-xl font-medium leading-none text-mono">{title}</h1>
                        <div className="flex items-center gap-2 text-sm font-normal text-secondary-foreground">
                            {currency.name} ({currency.symbol})
                        </div>
                    </div>
                    <Link href={index(currency)} className="sgh-btn sgh-btn-light">
                        <IconArrowLeft className="rtl:rotate-180" aria-hidden />
                        {t('common.back')}
                    </Link>
                </div>
            </div>

            <div className="sgh-container-fixed">
                <div className="grid max-w-xl gap-5 lg:gap-7.5">
                    <div className="sgh-card">
                        <div className="sgh-card-header">
                            <h3 className="sgh-card-title">{cardTitle}</h3>
                        </div>
                        <div className="sgh-card-content p-5 lg:p-7.5">{children}</div>
                    </div>
                </div>
            </div>
        </>
    );
}

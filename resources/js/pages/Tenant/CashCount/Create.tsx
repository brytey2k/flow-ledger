import { Form, Head, Link } from '@inertiajs/react';
import { IconArrowLeft, IconCheckFilled } from '@tabler/icons-react';
import { useState } from 'react';
import { PageBody, PageHeader } from '@/components/ui/PageHeader';
import { cn } from '@/lib/cn';
import { useTranslation } from '@/lib/i18n';
import { store } from '@/routes/cash-count';
import { index as cashbookIndex } from '@/routes/cashbook';
import type { CashCountCreateProps } from '@/generated/data';

const TYPES = ['note', 'coin'] as const;

/** A sum to two places with comma grouping, as the Blade form's script (and number_format) wrote it. */
function formatAmount(value: number): string {
    return value.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
}

export default function Create({ branch, currency, balance, formattedBalance, denominations }: CashCountCreateProps) {
    const { t } = useTranslation();
    const [quantities, setQuantities] = useState<string[]>(() => denominations.map(() => '0'));

    const countedTotal = Math.round(denominations.reduce((sum, denomination, index) => sum + (Number(quantities[index]) || 0) * denomination.value, 0) * 100) / 100;
    const difference = Math.round((countedTotal - balance) * 100) / 100;
    const balanced = Math.abs(difference) <= 0.01;
    const differenceText = balanced ? t('cash_count.status.equal') : `${difference > 0 ? '+' : '−'}${currency.symbol} ${formatAmount(Math.abs(difference))}`;
    const differenceClass = balanced ? 'text-success' : difference > 0 ? 'text-warning' : 'text-danger';

    const setQuantity = (index: number, value: string) => setQuantities((current) => current.map((quantity, i) => (i === index ? value : quantity)));

    return (
        <>
            <Head title={t('cash_count.create_title')} />
            <PageHeader
                title={t('cash_count.create_title')}
                subtitle={`${branch.name} · ${currency.name} (${currency.symbol})`}
                actions={
                    <Link href={cashbookIndex(branch)} className="sgh-btn sgh-btn-light">
                        <IconArrowLeft className="rtl:rotate-180" aria-hidden />
                        {t('common.back')}
                    </Link>
                }
            />
            <PageBody>
                <Form action={store(branch)} className="flex flex-col gap-5" disableWhileProcessing>
                    {({ errors, processing }) => (
                        <>
                            <div className="sgh-card">
                                <div className="sgh-card-header">
                                    <h3 className="sgh-card-title">{t('cash_count.labels.counted_total')}</h3>
                                    <div className="flex items-center gap-3">
                                        <div className="flex flex-col items-end gap-0.5">
                                            <span className="text-xs text-secondary-foreground">{t('cash_count.labels.balance_at_count')}</span>
                                            <span className="text-sm font-semibold text-mono">
                                                {currency.symbol} {formattedBalance}
                                            </span>
                                        </div>
                                        <div className="h-8 w-px bg-border"></div>
                                        <div className="flex flex-col items-end gap-0.5">
                                            <span className="text-xs text-secondary-foreground">{t('cash_count.labels.counted_total')}</span>
                                            <span className="text-sm font-semibold text-mono">{`${currency.symbol} ${formatAmount(countedTotal)}`}</span>
                                        </div>
                                        <div className="h-8 w-px bg-border"></div>
                                        <div className="flex flex-col items-end gap-0.5">
                                            <span className="text-xs text-secondary-foreground">{t('cash_count.labels.difference')}</span>
                                            <span className={cn('text-sm font-semibold', differenceClass)}>{differenceText}</span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {TYPES.map((type) => {
                                const ofType = denominations.map((denomination, index) => ({ denomination, index })).filter(({ denomination }) => denomination.type === type);

                                if (ofType.length === 0) {
                                    return null;
                                }

                                return (
                                    <div key={type} className="sgh-card">
                                        <div className="sgh-card-header">
                                            <h3 className="sgh-card-title">{t(`cash_count.type_headings.${type}`)}</h3>
                                            <span className="text-sm text-secondary-foreground">{t('cash_count.labels.quantity')}</span>
                                        </div>
                                        <div className="sgh-card-content p-5 lg:p-7.5">
                                            <div className="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                                                {ofType.map(({ denomination, index }) => (
                                                    <div key={denomination.id} className="flex items-center justify-between gap-3 rounded-lg border border-border p-3">
                                                        <div className="flex flex-col gap-0.5">
                                                            <span className="text-sm font-medium text-mono">{denomination.label}</span>
                                                            <span className="text-xs text-secondary-foreground">
                                                                {currency.symbol} {denomination.formattedValue}
                                                            </span>
                                                        </div>
                                                        <input type="hidden" name={`items[${index}][denomination_id]`} value={denomination.id} />
                                                        <input
                                                            type="number"
                                                            name={`items[${index}][quantity]`}
                                                            value={quantities[index]}
                                                            onChange={(event) => setQuantity(index, event.target.value)}
                                                            min={0}
                                                            step={1}
                                                            className={cn('sgh-input w-24 text-right', errors[`items.${index}.quantity`] && 'border-danger')}
                                                            placeholder="0"
                                                            aria-label={denomination.label}
                                                            aria-invalid={errors[`items.${index}.quantity`] ? true : undefined}
                                                        />
                                                    </div>
                                                ))}
                                            </div>
                                        </div>
                                    </div>
                                );
                            })}

                            <div className="sgh-card">
                                <div className="sgh-card-header">
                                    <h3 className="sgh-card-title">{t('cash_count.labels.notes')}</h3>
                                </div>
                                <div className="sgh-card-content p-5 lg:p-7.5">
                                    <textarea
                                        name="notes"
                                        rows={3}
                                        className={cn('sgh-textarea w-full', errors.notes && 'border-danger')}
                                        placeholder={`${t('cash_count.labels.notes')}...`}
                                        aria-label={t('cash_count.labels.notes')}
                                    />
                                    {errors.notes && <p className="mt-1 text-sm text-danger">{errors.notes}</p>}
                                </div>
                            </div>

                            <div className="flex items-center gap-2.5">
                                <button type="submit" className="sgh-btn sgh-btn-primary" disabled={processing}>
                                    <IconCheckFilled aria-hidden />
                                    {t('cash_count.buttons.submit')}
                                </button>
                                <Link href={cashbookIndex(branch)} className="sgh-btn sgh-btn-light">
                                    {t('common.cancel')}
                                </Link>
                            </div>
                        </>
                    )}
                </Form>
            </PageBody>
        </>
    );
}

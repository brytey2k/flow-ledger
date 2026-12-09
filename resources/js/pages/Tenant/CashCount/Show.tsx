import { Head, Link } from '@inertiajs/react';
import { IconArrowDownCircleFilled, IconArrowLeft, IconArrowUpCircleFilled, IconCircleCheckFilled, IconPlusFilled, IconTrashFilled } from '@tabler/icons-react';
import { ConfirmButton } from '@/components/ui/ConfirmDialog';
import { PageBody, PageHeader } from '@/components/ui/PageHeader';
import { cn } from '@/lib/cn';
import { useFormatters } from '@/lib/format';
import { useTranslation } from '@/lib/i18n';
import { create, destroy, index } from '@/routes/cash-count';
import type { CashCountShowProps } from '@/generated/data';

const TYPES = ['note', 'coin'] as const;

export default function Show({ branch, currency, cashCount, items, can }: CashCountShowProps) {
    const { t } = useTranslation();
    const { date, time } = useFormatters();

    const status = {
        equal: { icon: IconCircleCheckFilled, circle: 'bg-success/10', text: 'text-success', label: t('cash_count.status.equal'), detail: `${t('cash_count.labels.difference')}: 0.00` },
        surplus: {
            icon: IconArrowUpCircleFilled,
            circle: 'bg-warning/10',
            text: 'text-warning',
            label: t('cash_count.status.surplus'),
            detail: `+${currency.symbol} ${cashCount.difference} ${t('cash_count.labels.difference')}`,
        },
        deficit: {
            icon: IconArrowDownCircleFilled,
            circle: 'bg-danger/10',
            text: 'text-danger',
            label: t('cash_count.status.deficit'),
            detail: `−${currency.symbol} ${cashCount.difference} ${t('cash_count.labels.difference')}`,
        },
    }[cashCount.status as 'equal' | 'surplus' | 'deficit'];
    const StatusIcon = status.icon;

    return (
        <>
            <Head title={t('cash_count.show_title')} />
            <PageHeader
                title={t('cash_count.show_title')}
                subtitle={`${branch.name} · ${date(cashCount.countedAt)} ${time(cashCount.countedAt)}`}
                actions={
                    <>
                        <Link href={index(branch)} className="sgh-btn sgh-btn-light">
                            <IconArrowLeft className="rtl:rotate-180" aria-hidden />
                            {t('cash_count.buttons.back_to_history')}
                        </Link>
                        {can.create && (
                            <Link href={create(branch)} className="sgh-btn sgh-btn-primary">
                                <IconPlusFilled aria-hidden />
                                {t('cash_count.buttons.new_count')}
                            </Link>
                        )}
                    </>
                }
            />
            <PageBody>
                <div className="sgh-card">
                    <div className="sgh-card-content p-6 lg:p-8">
                        <div className="flex flex-wrap items-center justify-between gap-6">
                            <div className="flex items-center gap-4">
                                <div className={cn('flex h-14 w-14 items-center justify-center rounded-full', status.circle)}>
                                    <StatusIcon className={cn('text-3xl', status.text)} aria-hidden />
                                </div>
                                <div>
                                    <p className={cn('text-2xl font-bold', status.text)}>{status.label}</p>
                                    <p className="text-sm text-secondary-foreground">{status.detail}</p>
                                </div>
                            </div>

                            <div className="grid grid-cols-2 gap-6 text-right sm:grid-cols-3">
                                <div className="flex flex-col gap-0.5">
                                    <span className="text-xs text-secondary-foreground">{t('cash_count.labels.counted_total')}</span>
                                    <span className="text-lg font-semibold text-mono">
                                        {currency.symbol} {cashCount.countedTotal}
                                    </span>
                                </div>
                                <div className="flex flex-col gap-0.5">
                                    <span className="text-xs text-secondary-foreground">{t('cash_count.labels.balance_at_count')}</span>
                                    <span className="text-lg font-semibold text-mono">
                                        {currency.symbol} {cashCount.balanceAtCount}
                                    </span>
                                </div>
                                <div className="flex flex-col gap-0.5">
                                    <span className="text-xs text-secondary-foreground">{t('cash_count.labels.counted_by')}</span>
                                    <span className="text-sm font-medium text-foreground">{cashCount.countedByName ?? '—'}</span>
                                </div>
                            </div>
                        </div>

                        {cashCount.notes && (
                            <div className="mt-5 rounded-lg bg-muted p-4">
                                <p className="text-sm text-foreground">{cashCount.notes}</p>
                            </div>
                        )}
                    </div>
                </div>

                <div className="sgh-card sgh-card-grid">
                    <div className="sgh-card-header">
                        <h3 className="sgh-card-title">{t('cash_count.denominations.title')}</h3>
                        <span className="text-sm text-secondary-foreground">
                            {currency.name} ({currency.symbol})
                        </span>
                    </div>
                    <div className="sgh-card-table">
                        <div className="sgh-scrollable-x-auto border-b border-border">
                            <table className="sgh-table sgh-table-border">
                                <thead>
                                    <tr>
                                        <th className="min-w-[200px]">
                                            <span className="sgh-table-col">
                                                <span className="sgh-table-col-label">{t('cash_count.labels.denomination')}</span>
                                            </span>
                                        </th>
                                        <th className="min-w-[140px] text-right">
                                            <span className="sgh-table-col justify-end">
                                                <span className="sgh-table-col-label">{t('cash_count.denominations.labels.value')}</span>
                                            </span>
                                        </th>
                                        <th className="min-w-[100px] text-right">
                                            <span className="sgh-table-col justify-end">
                                                <span className="sgh-table-col-label">{t('cash_count.labels.quantity')}</span>
                                            </span>
                                        </th>
                                        <th className="min-w-[140px] text-right">
                                            <span className="sgh-table-col justify-end">
                                                <span className="sgh-table-col-label">{t('cash_count.labels.subtotal')}</span>
                                            </span>
                                        </th>
                                    </tr>
                                </thead>
                                {TYPES.map((type) => {
                                    const ofType = items.filter((item) => item.type === type);

                                    if (ofType.length === 0) {
                                        return null;
                                    }

                                    return (
                                        <tbody key={type}>
                                            <tr>
                                                <td colSpan={4} className="bg-muted px-4 py-2">
                                                    <span className="text-xs font-semibold uppercase tracking-wider text-secondary-foreground">{t(`cash_count.type_headings.${type}`)}</span>
                                                </td>
                                            </tr>
                                            {ofType.map((item) => (
                                                <tr key={item.id} className={item.quantity === 0 ? 'opacity-40' : ''}>
                                                    <td>
                                                        <span className="text-sm font-medium text-mono">{item.label}</span>
                                                    </td>
                                                    <td className="text-right">
                                                        <span className="text-sm text-foreground">
                                                            {currency.symbol} {item.value}
                                                        </span>
                                                    </td>
                                                    <td className="text-right">
                                                        <span className="text-sm font-medium text-foreground">{item.quantity}</span>
                                                    </td>
                                                    <td className="text-right">
                                                        <span className={cn('text-sm font-medium', item.quantity > 0 ? 'text-mono' : 'text-secondary-foreground')}>
                                                            {currency.symbol} {item.subtotal}
                                                        </span>
                                                    </td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    );
                                })}
                                <tfoot>
                                    <tr className="border-t-2 border-border">
                                        <td colSpan={3} className="text-right">
                                            <span className="text-sm font-semibold text-foreground">{t('cash_count.labels.counted_total')}</span>
                                        </td>
                                        <td className="text-right">
                                            <span className="text-sm font-bold text-mono">
                                                {currency.symbol} {cashCount.countedTotal}
                                            </span>
                                        </td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>

                {can.delete && (
                    <div className="flex justify-end">
                        <ConfirmButton
                            action={destroy({ branch: branch.id, cashCount: cashCount.id })}
                            message={t('cash_count.confirm_delete')}
                            confirmLabel={t('common.delete')}
                            buttonClassName="sgh-btn sgh-btn-light text-danger"
                        >
                            <IconTrashFilled aria-hidden />
                            {t('common.delete')}
                        </ConfirmButton>
                    </div>
                )}
            </PageBody>
        </>
    );
}

import { Form, Head, Link } from '@inertiajs/react';
import { IconArrowDownToArc, IconCalculatorFilled, IconClockFilled, IconCurrencyDollar, IconPlusFilled, IconTrashFilled } from '@tabler/icons-react';
import { Card } from '@/components/ui/Card';
import { ConfirmButton } from '@/components/ui/ConfirmDialog';
import { EmptyState } from '@/components/ui/EmptyState';
import { PageHeader } from '@/components/ui/PageHeader';
import { Pagination } from '@/components/ui/Pagination';
import { DataTable, Th } from '@/components/ui/Table';
import { cn } from '@/lib/cn';
import { useFormatters } from '@/lib/format';
import { useTranslation } from '@/lib/i18n';
import { create as cashCountCreate, index as cashCountIndex } from '@/routes/cash-count';
import { create, destroy, index } from '@/routes/cashbook';
import type { CashbookIndexProps } from '@/generated/data';

export default function Index({ branch, currency, balance, entries, pagination, filters, exportUrl, today, can }: CashbookIndexProps) {
    const { t, tChoice } = useTranslation();
    const { date } = useFormatters();
    const filterLabel = 'text-xs font-medium text-secondary-foreground';

    return (
        <>
            <Head title={t('cashbook.index.title', { branch: branch.name })} />
            <PageHeader
                title={t('cashbook.index.title', { branch: branch.name })}
                subtitle={t('cashbook.index.subtitle', { currency: currency.name, symbol: currency.symbol })}
                actions={
                    <>
                        {can.viewCashCounts && (
                            <Link className="sgh-btn sgh-btn-light" href={cashCountIndex(branch)}>
                                <IconClockFilled className="text-sm" aria-hidden />
                                {t('cash_count.history_title')}
                            </Link>
                        )}
                        {can.export && (
                            <a className="sgh-btn sgh-btn-light" href={exportUrl}>
                                <IconArrowDownToArc aria-hidden />
                                {t('cashbook.index.export')}
                            </a>
                        )}
                        {can.countCash && (
                            <Link className="sgh-btn sgh-btn-light" href={cashCountCreate(branch)}>
                                <IconCalculatorFilled aria-hidden />
                                {t('cash_count.buttons.count_cash')}
                            </Link>
                        )}
                        {can.addReceipt && (
                            <Link className="sgh-btn sgh-btn-primary" href={create(branch)}>
                                <IconPlusFilled aria-hidden />
                                {t('cashbook.index.add_receipt')}
                            </Link>
                        )}
                    </>
                }
            />

            <div className="sgh-container-fixed">
                <div className="grid gap-5 lg:gap-7.5">
                    <div className="sgh-card">
                        <div className="sgh-card-header">
                            <h3 className="sgh-card-title">{t('cashbook.index.balance_card')}</h3>
                            <div className="flex items-center gap-2">
                                <span className="sgh-badge sgh-badge-sm sgh-badge-outline text-lg font-semibold">
                                    {currency.symbol} {balance}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div className="sgh-container-fixed mt-5">
                <Form action={index.url(branch)} method="get" options={{ preserveScroll: true }} className="sgh-card p-5">
                    <div className="grid grid-cols-2 gap-4 lg:grid-cols-3 xl:grid-cols-6">
                        <div className="flex flex-col gap-1">
                            <label className={filterLabel} htmlFor="date_from">
                                {t('cashbook.filter.date_from')}
                            </label>
                            <input id="date_from" type="date" name="date_from" defaultValue={filters.dateFrom ?? ''} className="sgh-input sgh-input-sm" max={today} />
                        </div>
                        <div className="flex flex-col gap-1">
                            <label className={filterLabel} htmlFor="date_to">
                                {t('cashbook.filter.date_to')}
                            </label>
                            <input id="date_to" type="date" name="date_to" defaultValue={filters.dateTo ?? ''} className="sgh-input sgh-input-sm" max={today} />
                        </div>
                        <div className="flex flex-col gap-1">
                            <label className={filterLabel} htmlFor="type">
                                {t('cashbook.filter.type')}
                            </label>
                            <select id="type" name="type" defaultValue={filters.type ?? ''} className="sgh-select sgh-select-sm">
                                <option value="">{t('common.all')}</option>
                                <option value="debit">{t('cashbook.entry_types.debit')}</option>
                                <option value="credit">{t('cashbook.entry_types.credit')}</option>
                            </select>
                        </div>
                        <div className="flex flex-col gap-1">
                            <label className={filterLabel} htmlFor="description">
                                {t('cashbook.filter.description')}
                            </label>
                            <input
                                id="description"
                                type="text"
                                name="description"
                                defaultValue={filters.description ?? ''}
                                placeholder={t('cashbook.filter.description_placeholder')}
                                className="sgh-input sgh-input-sm"
                            />
                        </div>
                        <div className="flex flex-col gap-1">
                            <label className={filterLabel} htmlFor="amount_min">
                                {t('cashbook.filter.amount_min')}
                            </label>
                            <input id="amount_min" type="number" name="amount_min" defaultValue={filters.amountMin ?? ''} min="0" step="0.01" className="sgh-input sgh-input-sm" />
                        </div>
                        <div className="flex flex-col gap-1">
                            <label className={filterLabel} htmlFor="amount_max">
                                {t('cashbook.filter.amount_max')}
                            </label>
                            <input id="amount_max" type="number" name="amount_max" defaultValue={filters.amountMax ?? ''} min="0" step="0.01" className="sgh-input sgh-input-sm" />
                        </div>
                    </div>
                    <div className="mt-4 flex items-center gap-2">
                        <button type="submit" className="sgh-btn sgh-btn-sm sgh-btn-primary">
                            {t('common.apply_filters')}
                        </button>
                        <Link href={index(branch)} className="sgh-btn sgh-btn-sm sgh-btn-light">
                            {t('common.clear_filters')}
                        </Link>
                    </div>
                </Form>
            </div>

            <div className="sgh-container-fixed mt-5">
                <div className="grid gap-5 lg:gap-7.5">
                    <Card
                        title={t('cashbook.index.entries_card')}
                        flush
                        actions={<span className="sgh-badge sgh-badge-sm sgh-badge-outline">{tChoice('cashbook.entries_count', pagination.total)}</span>}
                    >
                        {entries.length === 0 ? (
                            <EmptyState
                                icon={IconCurrencyDollar}
                                title={t('cashbook.empty.heading')}
                                subtitle={t('cashbook.empty.subtext')}
                                action={
                                    can.addReceipt && (
                                        <Link href={create(branch)} className="sgh-btn sgh-btn-primary">
                                            <IconPlusFilled aria-hidden />
                                            {t('cashbook.empty.add_manual')}
                                        </Link>
                                    )
                                }
                            />
                        ) : (
                            <>
                                <DataTable>
                                    <thead>
                                        <tr>
                                            <Th className="min-w-[130px]">{t('common.columns.date')}</Th>
                                            <Th className="min-w-[250px]">{t('common.columns.description')}</Th>
                                            <Th className="min-w-[140px]">{t('common.columns.reference')}</Th>
                                            <Th className="min-w-[100px] text-center">{t('common.columns.type')}</Th>
                                            <th className="min-w-[140px] text-right">
                                                <span className="sgh-table-col justify-end">
                                                    <span className="sgh-table-col-label">{t('common.columns.amount')}</span>
                                                </span>
                                            </th>
                                            <Th className="min-w-[80px] text-center">{t('common.columns.actions')}</Th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {entries.map((entry) => (
                                            <tr key={entry.id}>
                                                <td>
                                                    <span className="text-sm text-foreground">{date(entry.entryDate)}</span>
                                                </td>
                                                <td>
                                                    <div className="flex flex-col gap-0.5">
                                                        <span className="text-sm font-medium text-mono">{entry.description}</span>
                                                        {entry.notesExcerpt && <span className="text-2sm text-secondary-foreground">{entry.notesExcerpt}</span>}
                                                    </div>
                                                </td>
                                                <td>
                                                    <span className="text-sm text-foreground">{entry.reference ?? '—'}</span>
                                                </td>
                                                <td className="text-center">
                                                    {entry.type === 'debit' ? (
                                                        <span className="sgh-badge sgh-badge-sm sgh-badge sgh-badge-success">{t('cashbook.entry_types.debit')}</span>
                                                    ) : (
                                                        <span className="sgh-badge sgh-badge-sm sgh-badge sgh-badge-danger">{t('cashbook.entry_types.credit')}</span>
                                                    )}
                                                </td>
                                                <td className="text-right">
                                                    <span className={cn('text-sm font-medium', entry.type === 'debit' ? 'text-success' : 'text-danger')}>
                                                        {currency.symbol} {entry.amount}
                                                    </span>
                                                </td>
                                                <td className="text-center">
                                                    {entry.isManual ? (
                                                        can.deleteReceipt && (
                                                            <ConfirmButton
                                                                action={destroy({ branch: branch.id, entry: entry.id })}
                                                                message={t('cashbook.confirm_delete')}
                                                                confirmLabel={t('common.delete')}
                                                                buttonClassName="sgh-btn sgh-btn-sm sgh-btn-icon sgh-btn-ghost text-danger"
                                                                buttonLabel={t('common.delete')}
                                                            >
                                                                <IconTrashFilled className="text-lg" aria-hidden />
                                                            </ConfirmButton>
                                                        )
                                                    ) : (
                                                        <span className="text-xs text-secondary-foreground">{t('common.auto')}</span>
                                                    )}
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </DataTable>
                                {pagination.lastPage > 1 && (
                                    <div className="sgh-card-footer p-5">
                                        <Pagination pagination={pagination} />
                                    </div>
                                )}
                            </>
                        )}
                    </Card>
                </div>
            </div>
        </>
    );
}

import { Head, Link } from '@inertiajs/react';
import { IconArrowLeft, IconCalculatorFilled, IconEyeFilled, IconPlusFilled, IconTrashFilled } from '@tabler/icons-react';
import { Card } from '@/components/ui/Card';
import { ConfirmButton } from '@/components/ui/ConfirmDialog';
import { EmptyState } from '@/components/ui/EmptyState';
import { IndexFilters } from '@/components/ui/IndexFilters';
import { PageBody, PageHeader } from '@/components/ui/PageHeader';
import { Pagination } from '@/components/ui/Pagination';
import { DataTable, Th } from '@/components/ui/Table';
import { CashCountDifferenceBadge } from '@/components/cash-count/CashCountDifferenceBadge';
import { useFormatters } from '@/lib/format';
import { useTranslation } from '@/lib/i18n';
import { create, destroy, index, show } from '@/routes/cash-count';
import { index as cashbookIndex } from '@/routes/cashbook';
import type { CashCountsIndexProps } from '@/generated/data';

export default function Index({ branch, currency, cashCounts, pagination, filters, can }: CashCountsIndexProps) {
    const { t, tChoice } = useTranslation();
    const { date, time } = useFormatters();

    const countButton = can.create && (
        <Link className="sgh-btn sgh-btn-primary" href={create(branch)}>
            <IconPlusFilled aria-hidden />
            {t('cash_count.buttons.count_cash')}
        </Link>
    );

    return (
        <>
            <Head title={t('cash_count.history_title')} />
            <PageHeader
                title={t('cash_count.history_title')}
                subtitle={branch.name}
                actions={
                    <>
                        <Link href={cashbookIndex(branch)} className="sgh-btn sgh-btn-light">
                            <IconArrowLeft className="rtl:rotate-180" aria-hidden />
                            {t('common.back')}
                        </Link>
                        {countButton}
                    </>
                }
            />
            <PageBody
                top={
                    <IndexFilters action={index.url(branch)} query={filters.query} searchPlaceholder={t('cash_count.search_placeholder')}>
                        <div className="flex flex-col gap-1">
                            <label htmlFor="date_from" className="sgh-form-label">
                                {t('cash_count.filters.date_from')}
                            </label>
                            <input id="date_from" name="date_from" type="date" defaultValue={filters.dateFrom ?? ''} className="sgh-input w-full" />
                        </div>
                        <div className="flex flex-col gap-1">
                            <label htmlFor="date_to" className="sgh-form-label">
                                {t('cash_count.filters.date_to')}
                            </label>
                            <input id="date_to" name="date_to" type="date" defaultValue={filters.dateTo ?? ''} className="sgh-input w-full" />
                        </div>
                    </IndexFilters>
                }
            >
                <Card
                    title={t('cash_count.history_title')}
                    flush
                    actions={<span className="sgh-badge sgh-badge-sm sgh-badge-outline">{tChoice('cash_count.count', pagination.total)}</span>}
                >
                    {cashCounts.length === 0 ? (
                        <EmptyState icon={IconCalculatorFilled} title={t('cash_count.empty.title')} subtitle={t('cash_count.empty.description')} action={countButton} />
                    ) : (
                        <>
                            <DataTable>
                                <thead>
                                    <tr>
                                        <Th className="min-w-[160px]">{t('cash_count.labels.counted_at')}</Th>
                                        <Th className="min-w-[160px]">{t('cash_count.labels.counted_by')}</Th>
                                        <th className="min-w-[140px] text-right">
                                            <span className="sgh-table-col justify-end">
                                                <span className="sgh-table-col-label">{t('cash_count.labels.counted_total')}</span>
                                            </span>
                                        </th>
                                        <th className="min-w-[140px] text-right">
                                            <span className="sgh-table-col justify-end">
                                                <span className="sgh-table-col-label">{t('cash_count.labels.balance_at_count')}</span>
                                            </span>
                                        </th>
                                        <Th className="min-w-[120px] text-center">{t('cash_count.labels.difference')}</Th>
                                        <Th className="min-w-[100px] text-center">{t('common.columns.actions')}</Th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {cashCounts.map((cashCount) => (
                                        <tr key={cashCount.id}>
                                            <td>
                                                <div className="flex flex-col gap-0.5">
                                                    <span className="text-sm text-foreground">{date(cashCount.countedAt)}</span>
                                                    <span className="text-2sm text-secondary-foreground">{time(cashCount.countedAt)}</span>
                                                </div>
                                            </td>
                                            <td>
                                                <span className="text-sm text-foreground">{cashCount.countedByName ?? '—'}</span>
                                            </td>
                                            <td className="text-right">
                                                <span className="text-sm font-medium text-foreground">
                                                    {currency.symbol} {cashCount.countedTotal}
                                                </span>
                                            </td>
                                            <td className="text-right">
                                                <span className="text-sm text-secondary-foreground">
                                                    {currency.symbol} {cashCount.balanceAtCount}
                                                </span>
                                            </td>
                                            <td className="text-center">
                                                <CashCountDifferenceBadge cashCount={cashCount} symbol={currency.symbol} />
                                            </td>
                                            <td className="text-center">
                                                <div className="flex items-center justify-center gap-2">
                                                    {can.view && (
                                                        <Link
                                                            href={show({ branch: branch.id, cashCount: cashCount.id })}
                                                            className="sgh-btn sgh-btn-sm sgh-btn-icon sgh-btn-ghost text-primary"
                                                            title={t('common.view')}
                                                        >
                                                            <IconEyeFilled className="text-lg" aria-hidden />
                                                        </Link>
                                                    )}
                                                    {can.delete && (
                                                        <ConfirmButton
                                                            action={destroy({ branch: branch.id, cashCount: cashCount.id })}
                                                            message={t('cash_count.confirm_delete')}
                                                            confirmLabel={t('common.delete')}
                                                            buttonClassName="sgh-btn sgh-btn-sm sgh-btn-icon sgh-btn-ghost text-danger"
                                                            buttonLabel={t('common.delete')}
                                                        >
                                                            <IconTrashFilled className="text-lg" aria-hidden />
                                                        </ConfirmButton>
                                                    )}
                                                </div>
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
            </PageBody>
        </>
    );
}

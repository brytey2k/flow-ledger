import { Link } from '@inertiajs/react';
import { ExportButtons } from '@/components/reports/ExportButtons';
import { ReportCard, ReportEmpty } from '@/components/reports/ReportCard';
import { DateRangeFilters, ReportFilters } from '@/components/reports/ReportFilters';
import { ReportBody, ReportHeader } from '@/components/reports/ReportHeader';
import { STATUS_BADGES, humanize, translateOr } from '@/components/reports/reportFormat';
import { DataTable, Th } from '@/components/ui/Table';
import { useFormatters } from '@/lib/format';
import { useTranslation } from '@/lib/i18n';
import { requestsByStatus } from '@/routes/reports';
import { requestsByStatus as exportRoute } from '@/routes/reports/export';
import type { RequestStatusRowData, RequestsByStatusProps } from '@/generated/data';

export default function RequestsByStatus({
    dateFrom,
    dateTo,
    paymentStatuses,
    retirementStatuses,
    paymentTotal,
    paymentTotalValue,
    retirementTotal,
    retirementTotalValue,
}: RequestsByStatusProps) {
    const { t } = useTranslation();

    return (
        <>
            <ReportHeader
                title={t('reports.requests_by_status.title')}
                description={t('reports.requests_by_status.description')}
                actions={<ExportButtons route={exportRoute} />}
            />
            <ReportBody>
                <ReportFilters action={requestsByStatus.url()} resetHref={requestsByStatus.url()} buttonOrder="size-first">
                    <DateRangeFilters dateFrom={dateFrom} dateTo={dateTo} />
                </ReportFilters>

                <div className="grid gap-5 lg:grid-cols-2">
                    <StatusCard
                        title={t('reports.requests_by_status.payment_requests')}
                        empty={t('reports.requests_by_status.payment_empty')}
                        rows={paymentStatuses}
                        total={paymentTotal}
                        totalValue={paymentTotalValue}
                    />
                    <StatusCard
                        title={t('reports.requests_by_status.retirement_requests')}
                        empty={t('reports.requests_by_status.retirement_empty')}
                        rows={retirementStatuses}
                        total={retirementTotal}
                        totalValue={retirementTotalValue}
                    />
                </div>
            </ReportBody>
        </>
    );
}

/**
 * One kind of request's statuses: how many, their share and their value. A count links to its breakdown where the
 * row has one.
 */
function StatusCard({ title, empty, rows, total, totalValue }: { title: string; empty: string; rows: RequestStatusRowData[]; total: number; totalValue: string }) {
    const { t } = useTranslation();
    const { number } = useFormatters();

    return (
        <ReportCard title={title} badge={t('reports.total_count', { count: total })}>
            {rows.length === 0 ? (
                <ReportEmpty message={empty} className="py-8" />
            ) : (
                <DataTable>
                    <thead>
                        <tr>
                            <Th>{t('reports.columns.status')}</Th>
                            <Th>{t('reports.columns.count')}</Th>
                            <Th>{t('reports.columns.percent_of_total')}</Th>
                            <Th>{t('reports.columns.total_value')}</Th>
                        </tr>
                    </thead>
                    <tbody>
                        {rows.map((row) => (
                            <tr key={row.status}>
                                <td>
                                    <span className={`sgh-badge sgh-badge-sm ${STATUS_BADGES[row.status] ?? 'sgh-badge-outline'}`}>
                                        {translateOr(t, `reports.statuses.${row.status}`, humanize(row.status))}
                                    </span>
                                </td>
                                <td>
                                    {row.breakdownUrl ? (
                                        <Link href={row.breakdownUrl} className="text-sm font-semibold text-primary hover:underline">
                                            {number(row.count)}
                                        </Link>
                                    ) : (
                                        <span className="text-sm font-semibold text-mono">{number(row.count)}</span>
                                    )}
                                </td>
                                <td>
                                    <span className="text-sm text-secondary-foreground">{t('reports.percent', { value: row.percent })}</span>
                                </td>
                                <td>
                                    <span className="text-sm font-medium text-mono">{row.total}</span>
                                </td>
                            </tr>
                        ))}
                    </tbody>
                    <tfoot>
                        <tr className="bg-muted/30">
                            <td className="text-sm font-semibold">{t('reports.total')}</td>
                            <td className="text-sm font-semibold">{number(total)}</td>
                            <td className="text-sm text-secondary-foreground">{t('reports.percent', { value: 100 })}</td>
                            <td className="text-sm font-semibold text-mono">{totalValue}</td>
                        </tr>
                    </tfoot>
                </DataTable>
            )}
        </ReportCard>
    );
}

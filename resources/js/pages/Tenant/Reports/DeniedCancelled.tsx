import { Link } from '@inertiajs/react';
import { IconCircleMinus, IconXFilled } from '@tabler/icons-react';
import { ExportButtons } from '@/components/reports/ExportButtons';
import { ReportCard, ReportEmpty } from '@/components/reports/ReportCard';
import { BranchFilter, DateRangeFilters, ReportFilters, TypeFilter } from '@/components/reports/ReportFilters';
import { ReportBody, ReportHeader } from '@/components/reports/ReportHeader';
import { humanize, translateOr } from '@/components/reports/reportFormat';
import { DataTable, Th } from '@/components/ui/Table';
import { useFormatters } from '@/lib/format';
import { useTranslation } from '@/lib/i18n';
import { deniedCancelled } from '@/routes/reports';
import { deniedCancelled as exportRoute } from '@/routes/reports/export';
import type { DeniedCancelledProps } from '@/generated/data';

export default function DeniedCancelled({
    dateFrom,
    dateTo,
    branches,
    branchId,
    type,
    deniedCount,
    cancelledCount,
    groups,
    groupCount,
    totalCount,
    totalValue,
}: DeniedCancelledProps) {
    const { t } = useTranslation();
    const { number } = useFormatters();

    return (
        <>
            <ReportHeader
                title={t('reports.denied_cancelled.title')}
                description={t('reports.denied_cancelled.description')}
                actions={<ExportButtons route={exportRoute} />}
            />
            <ReportBody>
                <ReportFilters action={deniedCancelled.url()} resetHref={deniedCancelled.url()} buttonOrder="size-first">
                    <DateRangeFilters dateFrom={dateFrom} dateTo={dateTo} />
                    <BranchFilter branches={branches} branchId={branchId} />
                    <TypeFilter type={type} allLabel={t('reports.filters.all_types')} />
                </ReportFilters>

                <div className="grid gap-5 sm:grid-cols-2">
                    <div className="sgh-card p-5">
                        <div className="flex items-center gap-3 mb-2">
                            <div className="flex size-8 items-center justify-center rounded-lg bg-danger/10">
                                <IconXFilled className="text-sm text-danger" aria-hidden />
                            </div>
                            <div className="text-xs text-secondary-foreground">{t('reports.denied_cancelled.denied')}</div>
                        </div>
                        <div className="text-2xl font-semibold text-mono">{number(deniedCount)}</div>
                        <div className="text-xs text-secondary-foreground mt-1">{t('reports.denied_cancelled.denied_in_period')}</div>
                    </div>
                    <div className="sgh-card p-5">
                        <div className="flex items-center gap-3 mb-2">
                            <div className="flex size-8 items-center justify-center rounded-lg bg-warning/10">
                                <IconCircleMinus className="text-sm text-warning" aria-hidden />
                            </div>
                            <div className="text-xs text-secondary-foreground">{t('reports.denied_cancelled.cancelled')}</div>
                        </div>
                        <div className="text-2xl font-semibold text-mono">{number(cancelledCount)}</div>
                        <div className="text-xs text-secondary-foreground mt-1">{t('reports.denied_cancelled.cancelled_in_period')}</div>
                    </div>
                </div>

                <ReportCard title={t('reports.denied_cancelled.card_title')} badge={t('reports.denied_cancelled.groups', { count: groupCount })}>
                    {groupCount === 0 ? (
                        <ReportEmpty message={t('reports.denied_cancelled.empty')} />
                    ) : (
                        <DataTable>
                            <thead>
                                <tr>
                                    <Th>{t('reports.columns.branch')}</Th>
                                    <Th>{t('reports.columns.type')}</Th>
                                    <Th>{t('reports.columns.status')}</Th>
                                    <Th colClassName="sgh-table-col-end">{t('reports.columns.count')}</Th>
                                    <Th colClassName="sgh-table-col-end">{t('reports.columns.total_value')}</Th>
                                </tr>
                            </thead>
                            <tbody>
                                {groups.flatMap((group) =>
                                    group.rows.map((row, index) => (
                                        <tr key={row.breakdownUrl}>
                                            {index === 0 && (
                                                <td rowSpan={group.rows.length} className="align-top">
                                                    <span className="text-sm font-medium">{group.branchName}</span>
                                                </td>
                                            )}
                                            <td>
                                                <span className="sgh-badge sgh-badge-sm sgh-badge-outline">{translateOr(t, `reports.types.${row.type}`, humanize(row.type))}</span>
                                            </td>
                                            <td>
                                                <span className={`sgh-badge sgh-badge-sm ${row.status === 'denied' ? 'sgh-badge-danger' : 'sgh-badge-warning'}`}>
                                                    {translateOr(t, `reports.statuses.${row.status}`, humanize(row.status))}
                                                </span>
                                            </td>
                                            <td className="text-right">
                                                <Link href={row.breakdownUrl} className="text-sm font-semibold text-primary hover:underline">
                                                    {number(row.count)}
                                                </Link>
                                            </td>
                                            <td className="text-right">
                                                <span className="text-sm font-medium text-mono">{row.total}</span>
                                            </td>
                                        </tr>
                                    )),
                                )}
                            </tbody>
                            <tfoot>
                                <tr className="bg-muted/30">
                                    <td colSpan={3} className="text-sm font-semibold">
                                        {t('reports.total')}
                                    </td>
                                    <td className="text-right text-sm font-semibold text-mono">{number(totalCount)}</td>
                                    <td className="text-right text-sm font-semibold text-mono">{totalValue}</td>
                                </tr>
                            </tfoot>
                        </DataTable>
                    )}
                </ReportCard>
            </ReportBody>
        </>
    );
}

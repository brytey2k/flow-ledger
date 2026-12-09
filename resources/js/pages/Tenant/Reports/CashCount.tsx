import { Link } from '@inertiajs/react';
import { IconArrowRight, IconCalculatorFilled } from '@tabler/icons-react';
import { ExportButtons } from '@/components/reports/ExportButtons';
import { ReportCard, ReportEmpty } from '@/components/reports/ReportCard';
import { BranchFilter, DateRangeFilters, ReportFilters } from '@/components/reports/ReportFilters';
import { ReportBody, ReportHeader } from '@/components/reports/ReportHeader';
import { humanize, translateOr } from '@/components/reports/reportFormat';
import { DataTable, Th } from '@/components/ui/Table';
import { useTranslation } from '@/lib/i18n';
import { cashCount } from '@/routes/reports';
import { cashCount as exportRoute } from '@/routes/reports/export';
import type { CashCountReportProps } from '@/generated/data';

/** Each count status's badge colour. */
const STATUS_BADGES: Record<string, string> = {
    surplus: 'sgh-badge-success',
    deficit: 'sgh-badge-danger',
};

/** The text colour of a difference: a surplus, a deficit, or a match. */
const differenceTone = (sign: number): string => (sign > 0 ? 'text-success' : sign < 0 ? 'text-danger' : 'text-foreground');

export default function CashCount({ dateFrom, dateTo, branches, branchId, rows, totalCounts, withDiscrepancy, netDifference, netDifferenceFormatted }: CashCountReportProps) {
    const { t } = useTranslation();

    return (
        <>
            <ReportHeader title={t('reports.cash_count.title')} description={t('reports.cash_count.description')} actions={<ExportButtons route={exportRoute} />} />
            <ReportBody>
                <ReportFilters action={cashCount.url()}>
                    <DateRangeFilters dateFrom={dateFrom} dateTo={dateTo} />
                    <BranchFilter branches={branches} branchId={branchId} />
                </ReportFilters>

                <div className="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    <div className="sgh-card p-5">
                        <p className="text-xs text-secondary-foreground mb-1">{t('reports.cash_count.total_counts')}</p>
                        <p className="text-2xl font-semibold text-mono">{totalCounts}</p>
                    </div>
                    <div className="sgh-card p-5">
                        <p className="text-xs text-secondary-foreground mb-1">{t('reports.cash_count.with_discrepancy')}</p>
                        <p className={`text-2xl font-semibold ${withDiscrepancy > 0 ? 'text-warning' : 'text-success'}`}>{withDiscrepancy}</p>
                    </div>
                    <div className="sgh-card p-5">
                        <p className="text-xs text-secondary-foreground mb-1">{t('reports.cash_count.net_difference')}</p>
                        <p className={`text-2xl font-semibold ${differenceTone(netDifference > 0.01 ? 1 : netDifference < -0.01 ? -1 : 0)}`}>{netDifferenceFormatted}</p>
                    </div>
                </div>

                <ReportCard title={t('reports.cash_count.card_title')} badge={t('reports.records', { count: totalCounts })}>
                    {rows.length === 0 ? (
                        <ReportEmpty icon={IconCalculatorFilled} message={t('reports.cash_count.empty')} />
                    ) : (
                        <DataTable>
                            <thead>
                                <tr>
                                    <Th className="min-w-[130px]">{t('reports.columns.branch')}</Th>
                                    <Th className="min-w-[100px]">{t('reports.cash_count.currency')}</Th>
                                    <Th className="min-w-[150px]">{t('reports.cash_count.counted_at')}</Th>
                                    <Th className="min-w-[140px]">{t('reports.cash_count.counted_by')}</Th>
                                    <Th className="min-w-[130px]">{t('reports.cash_count.book_balance')}</Th>
                                    <Th className="min-w-[130px]">{t('reports.cash_count.counted_total')}</Th>
                                    <Th className="min-w-[120px]">{t('reports.cash_count.difference')}</Th>
                                    <Th className="min-w-[100px]">{t('reports.columns.status')}</Th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                {rows.map((row) => (
                                    <tr key={row.id}>
                                        <td>
                                            <span className="text-sm font-medium text-mono">{row.branchName ?? '—'}</span>
                                        </td>
                                        <td>
                                            <span className="text-sm text-foreground">{row.currencyCode ?? '—'}</span>
                                        </td>
                                        <td>
                                            <span className="text-sm text-foreground">{row.countedAt}</span>
                                        </td>
                                        <td>
                                            <span className="text-sm text-foreground">{row.countedBy ?? '—'}</span>
                                        </td>
                                        <td>
                                            <span className="text-sm font-medium text-mono">
                                                {row.currencySymbol} {row.bookBalance}
                                            </span>
                                        </td>
                                        <td>
                                            <span className="text-sm font-medium text-mono">
                                                {row.currencySymbol} {row.countedTotal}
                                            </span>
                                        </td>
                                        <td>
                                            <span className={`text-sm font-medium ${differenceTone(row.differenceSign)}`}>{row.difference}</span>
                                        </td>
                                        <td>
                                            <span className={`sgh-badge sgh-badge-sm ${STATUS_BADGES[row.status] ?? 'sgh-badge-neutral'}`}>
                                                {translateOr(t, `reports.cash_count.statuses.${row.status}`, humanize(row.status))}
                                            </span>
                                        </td>
                                        <td>
                                            {row.showUrl && (
                                                <Link href={row.showUrl} className="sgh-btn sgh-btn-xs sgh-btn-light">
                                                    {t('common.details')} <IconArrowRight className="text-xs" aria-hidden />
                                                </Link>
                                            )}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </DataTable>
                    )}
                </ReportCard>
            </ReportBody>
        </>
    );
}

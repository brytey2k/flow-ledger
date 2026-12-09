import { ExportButtons } from '@/components/reports/ExportButtons';
import { ReportCard, ReportEmpty } from '@/components/reports/ReportCard';
import { BranchFilter, DateRangeFilters, ReportFilters } from '@/components/reports/ReportFilters';
import { ReportBody, ReportHeader } from '@/components/reports/ReportHeader';
import { translateOr } from '@/components/reports/reportFormat';
import { DataTable, Th } from '@/components/ui/Table';
import { useFormatters } from '@/lib/format';
import { useTranslation } from '@/lib/i18n';
import { retirementVariance } from '@/routes/reports';
import { retirementVariance as exportRoute } from '@/routes/reports/export';
import type { RetirementVarianceProps } from '@/generated/data';

/** The text colour of a signed sum: up, down, or `zero` when it is nil. */
const signTone = (sign: number, zero: string): string => (sign > 0 ? 'text-success' : sign < 0 ? 'text-danger' : zero);

export default function RetirementVariance({ dateFrom, dateTo, branches, branchId, rows, totalDisbursed, totalExpended, netDifference, netSign }: RetirementVarianceProps) {
    const { t } = useTranslation();
    const { date } = useFormatters();

    return (
        <>
            <ReportHeader
                title={t('reports.retirement_variance.title')}
                description={t('reports.retirement_variance.description')}
                actions={<ExportButtons route={exportRoute} />}
            />
            <ReportBody>
                <ReportFilters action={retirementVariance.url()} resetHref={retirementVariance.url()} buttonOrder="size-first">
                    <DateRangeFilters dateFrom={dateFrom} dateTo={dateTo} />
                    <BranchFilter branches={branches} branchId={branchId} />
                </ReportFilters>

                {rows.length > 0 && (
                    <div className="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                        <div className="sgh-card p-5">
                            <div className="text-xs text-secondary-foreground mb-1">{t('reports.retirement_variance.total_disbursed')}</div>
                            <div className="text-xl font-semibold text-mono">{totalDisbursed}</div>
                        </div>
                        <div className="sgh-card p-5">
                            <div className="text-xs text-secondary-foreground mb-1">{t('reports.retirement_variance.total_expended')}</div>
                            <div className="text-xl font-semibold text-mono">{totalExpended}</div>
                        </div>
                        <div className="sgh-card p-5">
                            <div className="text-xs text-secondary-foreground mb-1">{t('reports.retirement_variance.net_difference')}</div>
                            <div className={`text-xl font-semibold ${signTone(netSign, 'text-mono')}`}>{netDifference}</div>
                        </div>
                    </div>
                )}

                <ReportCard title={t('reports.retirement_variance.card_title')} badge={t('reports.records', { count: rows.length })}>
                    {rows.length === 0 ? (
                        <ReportEmpty message={t('reports.retirement_variance.empty')} />
                    ) : (
                        <DataTable>
                            <thead>
                                <tr>
                                    <Th>{t('reports.columns.request_number')}</Th>
                                    <Th>{t('reports.columns.staff')}</Th>
                                    <Th>{t('reports.columns.branch')}</Th>
                                    <Th colClassName="sgh-table-col-end">{t('reports.retirement_variance.disbursed')}</Th>
                                    <Th colClassName="sgh-table-col-end">{t('reports.retirement_variance.expended')}</Th>
                                    <Th colClassName="sgh-table-col-end">{t('reports.retirement_variance.variance')}</Th>
                                    <Th>{t('reports.columns.type')}</Th>
                                    <Th>{t('reports.columns.approved')}</Th>
                                </tr>
                            </thead>
                            <tbody>
                                {rows.map((row) => (
                                    <tr key={row.paymentRequestId}>
                                        <td>
                                            <span className="text-sm font-medium text-mono">#{row.paymentRequestId}</span>
                                        </td>
                                        <td>
                                            <span className="text-sm text-secondary-foreground">{row.staffName}</span>
                                        </td>
                                        <td>
                                            <span className="text-sm text-secondary-foreground">{row.branchName}</span>
                                        </td>
                                        <td className="text-right">
                                            <span className="text-sm font-medium text-mono">
                                                {row.currencyCode} {row.disbursed}
                                            </span>
                                        </td>
                                        <td className="text-right">
                                            <span className="text-sm font-medium text-mono">
                                                {row.currencyCode} {row.expended}
                                            </span>
                                        </td>
                                        <td className="text-right">
                                            <span className={`text-sm font-semibold ${signTone(row.varianceSign, 'text-secondary-foreground')}`}>{row.variance}</span>
                                        </td>
                                        <td>
                                            <span
                                                className={`sgh-badge sgh-badge-sm ${row.differenceType === 'refund_to_company' ? 'sgh-badge-success' : row.differenceType === 'pay_to_staff' ? 'sgh-badge-warning' : 'sgh-badge-outline'}`}
                                            >
                                                {row.differenceType ? translateOr(t, `reports.retirement_variance.difference_types.${row.differenceType}`, row.differenceType) : ''}
                                            </span>
                                        </td>
                                        <td>
                                            <span className="text-sm text-secondary-foreground">{row.approvedAt ? date(row.approvedAt) : ''}</span>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                            <tfoot>
                                <tr className="bg-muted/30">
                                    <td colSpan={3} className="text-sm font-semibold">
                                        {t('reports.totals')}
                                    </td>
                                    <td className="text-right text-sm font-semibold text-mono">{totalDisbursed}</td>
                                    <td className="text-right text-sm font-semibold text-mono">{totalExpended}</td>
                                    <td className="text-right">
                                        <span className={`text-sm font-semibold ${signTone(netSign, 'text-secondary-foreground')}`}>{netDifference}</span>
                                    </td>
                                    <td colSpan={2}></td>
                                </tr>
                            </tfoot>
                        </DataTable>
                    )}
                </ReportCard>
            </ReportBody>
        </>
    );
}

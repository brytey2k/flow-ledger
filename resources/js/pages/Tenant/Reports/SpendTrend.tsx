import { Link } from '@inertiajs/react';
import { IconChartLine } from '@tabler/icons-react';
import { useMemo } from 'react';
import { ExportButtons } from '@/components/reports/ExportButtons';
import { ReportCard, ReportEmpty, ShareBar } from '@/components/reports/ReportCard';
import { ReportFilters, SelectFilter, TypeFilter } from '@/components/reports/ReportFilters';
import { ReportBody, ReportHeader } from '@/components/reports/ReportHeader';
import { SpendTrendChart } from '@/components/reports/SpendTrendChart';
import { DataTable, Th } from '@/components/ui/Table';
import { useFormatters } from '@/lib/format';
import { useTranslation } from '@/lib/i18n';
import { spendTrend } from '@/routes/reports';
import { spendTrend as exportRoute } from '@/routes/reports/export';
import type { SpendTrendProps } from '@/generated/data';

export default function SpendTrend({ year, years, type, months, yearCount, yearTotal }: SpendTrendProps) {
    const { t } = useTranslation();
    const { number } = useFormatters();
    const chart = useMemo(
        () => ({
            labels: months.map((month) => month.monthLabel),
            totals: months.map((month) => month.chartTotal),
            counts: months.map((month) => month.count),
            drillUrls: months.map((month) => month.drillUrl),
        }),
        [months],
    );

    return (
        <>
            <ReportHeader title={t('reports.spend_trend.title')} description={t('reports.spend_trend.description')} actions={<ExportButtons route={exportRoute} />} />
            <ReportBody>
                <ReportFilters action={spendTrend.url()}>
                    <SelectFilter name="year" label={t('reports.filters.year')} value={String(year)} options={years.map((value) => ({ value: String(value), label: String(value) }))} />
                    <TypeFilter type={type} />
                </ReportFilters>

                {months.length > 0 && (
                    <div className="sgh-card p-5">
                        <div className="flex items-center justify-between mb-4">
                            <h3 className="text-sm font-semibold text-mono">{t('reports.spend_trend.monthly_spend', { year })}</h3>
                            <span className="text-xs text-secondary-foreground">{t('reports.spend_trend.drill_hint')}</span>
                        </div>
                        <SpendTrendChart labels={chart.labels} totals={chart.totals} counts={chart.counts} drillUrls={chart.drillUrls} />
                    </div>
                )}

                <ReportCard title={t('reports.spend_trend.monthly_spend', { year })} badge={t('reports.spend_trend.months_with_data', { count: months.length })}>
                    {months.length === 0 ? (
                        <ReportEmpty icon={IconChartLine} message={t('reports.spend_trend.empty', { year })} />
                    ) : (
                        <DataTable>
                            <thead>
                                <tr>
                                    <Th className="min-w-[100px]">{t('reports.spend_trend.month')}</Th>
                                    <Th className="min-w-[100px]">{t('reports.columns.requests')}</Th>
                                    <Th className="min-w-[150px]">{t('reports.spend_trend.total_disbursed')}</Th>
                                    <Th className="min-w-[200px]">{t('reports.spend_trend.volume')}</Th>
                                </tr>
                            </thead>
                            <tbody>
                                {months.map((month) => (
                                    <tr key={month.drillUrl}>
                                        <td>
                                            <Link href={month.drillUrl} className="text-sm font-medium text-mono hover:text-primary hover:underline">
                                                {month.monthLabel} {year}
                                            </Link>
                                        </td>
                                        <td>
                                            <Link href={month.drillUrl} className="text-sm font-semibold text-primary hover:underline">
                                                {number(month.count)}
                                            </Link>
                                        </td>
                                        <td>
                                            <span className="text-sm font-semibold text-mono">{month.total}</span>
                                        </td>
                                        <td>
                                            <ShareBar
                                                percent={month.barPercent}
                                                trackClassName="h-2 w-40"
                                                label={<span className="text-xs text-secondary-foreground">{t('reports.percent', { value: month.barPercent })}</span>}
                                            />
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                            <tfoot>
                                <tr className="bg-muted/30">
                                    <td className="text-sm font-semibold">{t('reports.year_total')}</td>
                                    <td className="text-sm font-semibold">{number(yearCount)}</td>
                                    <td className="text-sm font-semibold text-mono">{yearTotal}</td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        </DataTable>
                    )}
                </ReportCard>
            </ReportBody>
        </>
    );
}

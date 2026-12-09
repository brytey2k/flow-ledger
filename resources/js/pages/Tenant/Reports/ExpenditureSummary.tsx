import { IconChartPieFilled } from '@tabler/icons-react';
import { ExportButtons } from '@/components/reports/ExportButtons';
import { ReportCard, ReportEmpty } from '@/components/reports/ReportCard';
import { DateRangeFilters, ReportFilters, SelectFilter, TypeFilter } from '@/components/reports/ReportFilters';
import { ReportBody, ReportHeader } from '@/components/reports/ReportHeader';
import { SpendTable } from '@/components/reports/SpendTable';
import { useTranslation } from '@/lib/i18n';
import { expenditureSummary } from '@/routes/reports';
import { expenditureSummary as exportRoute } from '@/routes/reports/export';
import type { ExpenditureSummaryProps } from '@/generated/data';

export default function ExpenditureSummary({ dateFrom, dateTo, groupBy, type, rows, totalCount, grandTotal }: ExpenditureSummaryProps) {
    const { t } = useTranslation();
    const groupLabel = t(`reports.group_labels.${groupBy}`);

    return (
        <>
            <ReportHeader
                title={t('reports.expenditure_summary.title')}
                description={t('reports.expenditure_summary.description')}
                actions={<ExportButtons route={exportRoute} />}
            />
            <ReportBody>
                <ReportFilters action={expenditureSummary.url()}>
                    <DateRangeFilters dateFrom={dateFrom} dateTo={dateTo} />
                    <SelectFilter
                        name="group_by"
                        label={t('reports.filters.group_by')}
                        value={groupBy}
                        options={[
                            { value: 'department', label: t('reports.group_labels.department') },
                            { value: 'branch', label: t('reports.group_labels.branch') },
                            { value: 'cost_code', label: t('reports.group_labels.cost_code') },
                        ]}
                    />
                    <TypeFilter type={type} />
                </ReportFilters>

                <ReportCard title={t('reports.expenditure_summary.card_title', { group: groupLabel })} badge={t('reports.date_range', { from: dateFrom, to: dateTo })}>
                    {rows.length === 0 ? (
                        <ReportEmpty icon={IconChartPieFilled} message={t('reports.expenditure_summary.empty')} />
                    ) : (
                        <SpendTable
                            rows={rows}
                            groupLabel={groupLabel}
                            totalLabel={t('reports.columns.total_amount')}
                            shareLabel={t('reports.columns.percent_of_total')}
                            totalCount={totalCount}
                            grandTotal={grandTotal}
                        />
                    )}
                </ReportCard>
            </ReportBody>
        </>
    );
}

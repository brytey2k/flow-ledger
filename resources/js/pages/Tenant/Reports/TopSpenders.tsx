import { IconTrophyFilled } from '@tabler/icons-react';
import { ExportButtons } from '@/components/reports/ExportButtons';
import { ReportCard, ReportEmpty } from '@/components/reports/ReportCard';
import { DateRangeFilters, ReportFilters, SelectFilter, TypeFilter } from '@/components/reports/ReportFilters';
import { ReportBody, ReportHeader } from '@/components/reports/ReportHeader';
import { SpendTable } from '@/components/reports/SpendTable';
import { useTranslation } from '@/lib/i18n';
import { topSpenders } from '@/routes/reports';
import { topSpenders as exportRoute } from '@/routes/reports/export';
import type { TopSpendersProps } from '@/generated/data';

export default function TopSpenders({ dateFrom, dateTo, groupBy, type, rows, totalCount, grandTotal }: TopSpendersProps) {
    const { t } = useTranslation();
    const byDepartment = groupBy === 'department';

    return (
        <>
            <ReportHeader title={t('reports.top_spenders.title')} description={t('reports.top_spenders.description')} actions={<ExportButtons route={exportRoute} />} />
            <ReportBody>
                <ReportFilters action={topSpenders.url()}>
                    <DateRangeFilters dateFrom={dateFrom} dateTo={dateTo} />
                    <SelectFilter
                        name="group_by"
                        label={t('reports.filters.group_by')}
                        value={groupBy}
                        options={[
                            { value: 'staff', label: t('reports.top_spenders.individual_staff') },
                            { value: 'department', label: t('reports.group_labels.department') },
                        ]}
                    />
                    <TypeFilter type={type} />
                </ReportFilters>

                <ReportCard
                    title={byDepartment ? t('reports.top_spenders.card_title_departments') : t('reports.top_spenders.card_title_staff')}
                    badge={t('reports.date_range', { from: dateFrom, to: dateTo })}
                >
                    {rows.length === 0 ? (
                        <ReportEmpty icon={IconTrophyFilled} message={t('reports.top_spenders.empty')} />
                    ) : (
                        <SpendTable
                            ranked
                            rows={rows}
                            groupLabel={byDepartment ? t('reports.group_labels.department') : t('reports.group_labels.staff')}
                            totalLabel={t('reports.top_spenders.total_spend')}
                            shareLabel={t('reports.top_spenders.share')}
                            totalCount={totalCount}
                            grandTotal={grandTotal}
                        />
                    )}
                </ReportCard>
            </ReportBody>
        </>
    );
}

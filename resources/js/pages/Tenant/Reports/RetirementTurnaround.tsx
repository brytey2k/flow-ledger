import { IconCircleCheckFilled } from '@tabler/icons-react';
import { ExportButtons } from '@/components/reports/ExportButtons';
import { ReportCard, ReportEmpty } from '@/components/reports/ReportCard';
import { DateRangeFilters, ReportFilters } from '@/components/reports/ReportFilters';
import { ReportBody, ReportHeader } from '@/components/reports/ReportHeader';
import { DataTable, Th } from '@/components/ui/Table';
import { useTranslation } from '@/lib/i18n';
import { retirementTurnaround } from '@/routes/reports';
import { retirementTurnaround as exportRoute } from '@/routes/reports/export';
import type { StageTurnaroundProps } from '@/generated/data';

export default function RetirementTurnaround({ dateFrom, dateTo, stages }: StageTurnaroundProps) {
    const { t } = useTranslation();
    const hours = (value: number): string => t('reports.hours_short', { value });
    const maxAvg = stages.reduce((max, stage) => Math.max(max, stage.avgHours), 0);

    return (
        <>
            <ReportHeader
                title={t('reports.retirement_turnaround.title')}
                description={t('reports.retirement_turnaround.description')}
                actions={<ExportButtons route={exportRoute} />}
            />
            <ReportBody>
                <ReportFilters action={retirementTurnaround.url()} resetHref={retirementTurnaround.url()} buttonOrder="size-first">
                    <DateRangeFilters dateFrom={dateFrom} dateTo={dateTo} />
                </ReportFilters>

                <ReportCard title={t('reports.retirement_turnaround.card_title')} badge={t('reports.retirement_turnaround.stages_count', { count: stages.length })}>
                    {stages.length === 0 ? (
                        <ReportEmpty icon={IconCircleCheckFilled} iconClassName="text-3xl text-secondary-foreground mb-3" message={t('reports.retirement_turnaround.empty')} />
                    ) : (
                        <DataTable>
                            <thead>
                                <tr>
                                    <Th>{t('reports.columns.stage')}</Th>
                                    <Th colClassName="sgh-table-col-end">{t('reports.retirement_turnaround.reviews')}</Th>
                                    <Th colClassName="sgh-table-col-end">{t('reports.columns.approved')}</Th>
                                    <Th colClassName="sgh-table-col-end">{t('reports.columns.sent_back')}</Th>
                                    <Th colClassName="sgh-table-col-end">{t('reports.retirement_turnaround.avg_hours')}</Th>
                                    <Th colClassName="sgh-table-col-end">{t('reports.retirement_turnaround.min_hours')}</Th>
                                    <Th colClassName="sgh-table-col-end">{t('reports.retirement_turnaround.max_hours')}</Th>
                                </tr>
                            </thead>
                            <tbody>
                                {stages.map((stage, index) => (
                                    <tr key={`${stage.stageName}-${index}`}>
                                        <td>
                                            <span className="text-sm font-medium">{stage.stageName}</span>
                                        </td>
                                        <td className="text-right">
                                            <span className="text-sm font-semibold text-mono">{stage.count}</span>
                                        </td>
                                        <td className="text-right">
                                            <span className="text-sm text-success font-medium">{stage.approved}</span>
                                        </td>
                                        <td className="text-right">
                                            <span className={`text-sm ${stage.sentBack > 0 ? 'text-warning font-medium' : 'text-secondary-foreground'}`}>{stage.sentBack}</span>
                                        </td>
                                        <td className="text-right">
                                            <span className={`text-sm font-semibold ${maxAvg > 0 && stage.avgHours >= maxAvg * 0.8 ? 'text-danger' : 'text-mono'}`}>
                                                {hours(stage.avgHours)}
                                            </span>
                                        </td>
                                        <td className="text-right">
                                            <span className="text-sm text-secondary-foreground">{hours(stage.minHours)}</span>
                                        </td>
                                        <td className="text-right">
                                            <span className="text-sm text-secondary-foreground">{hours(stage.maxHours)}</span>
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

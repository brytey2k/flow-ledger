import { IconRepeat } from '@tabler/icons-react';
import { ExportButtons } from '@/components/reports/ExportButtons';
import { ReportCard, ReportEmpty } from '@/components/reports/ReportCard';
import { DateRangeFilters, ReportFilters } from '@/components/reports/ReportFilters';
import { ReportBody, ReportHeader } from '@/components/reports/ReportHeader';
import { DataTable, Th } from '@/components/ui/Table';
import { useTranslation } from '@/lib/i18n';
import { approvalTurnaround } from '@/routes/reports';
import { approvalTurnaround as exportRoute } from '@/routes/reports/export';
import type { StageTurnaroundProps } from '@/generated/data';

export default function ApprovalTurnaround({ dateFrom, dateTo, stages }: StageTurnaroundProps) {
    const { t } = useTranslation();
    /** A duration in days from a day on, else in hours. */
    const duration = (hours: number, days: number): string => (hours >= 24 ? t('reports.days_short', { value: days }) : t('reports.hours_short', { value: hours }));

    return (
        <>
            <ReportHeader
                title={t('reports.approval_turnaround.title')}
                description={t('reports.approval_turnaround.description')}
                actions={<ExportButtons route={exportRoute} />}
            />
            <ReportBody>
                <ReportFilters action={approvalTurnaround.url()}>
                    <DateRangeFilters dateFrom={dateFrom} dateTo={dateTo} />
                </ReportFilters>

                <ReportCard title={t('reports.approval_turnaround.card_title')} badge={t('reports.date_range', { from: dateFrom, to: dateTo })}>
                    {stages.length === 0 ? (
                        <ReportEmpty icon={IconRepeat} message={t('reports.approval_turnaround.empty')} />
                    ) : (
                        <DataTable>
                            <thead>
                                <tr>
                                    <Th className="min-w-[180px]">{t('reports.columns.stage')}</Th>
                                    <Th className="min-w-[100px]">{t('reports.approval_turnaround.total_reviews')}</Th>
                                    <Th className="min-w-[100px]">{t('reports.columns.approved')}</Th>
                                    <Th className="min-w-[100px]">{t('reports.columns.sent_back')}</Th>
                                    <Th className="min-w-[120px]">{t('reports.approval_turnaround.avg_time')}</Th>
                                    <Th className="min-w-[100px]">{t('reports.approval_turnaround.fastest')}</Th>
                                    <Th className="min-w-[100px]">{t('reports.approval_turnaround.slowest')}</Th>
                                </tr>
                            </thead>
                            <tbody>
                                {stages.map((stage, index) => (
                                    <tr key={`${stage.stageName}-${index}`}>
                                        <td>
                                            <span className="text-sm font-medium text-mono">{stage.stageName}</span>
                                        </td>
                                        <td>
                                            <span className="text-sm text-foreground">{stage.count}</span>
                                        </td>
                                        <td>
                                            <span className="text-sm text-success font-medium">{stage.approved}</span>
                                        </td>
                                        <td>
                                            <span className="text-sm text-warning font-medium">{stage.sentBack}</span>
                                        </td>
                                        <td>
                                            <span
                                                className={`text-sm font-semibold text-mono ${stage.avgHours > 48 ? 'text-danger' : stage.avgHours > 24 ? 'text-warning' : 'text-foreground'}`}
                                            >
                                                {duration(stage.avgHours, stage.avgDays)}
                                            </span>
                                        </td>
                                        <td>
                                            <span className="text-sm text-secondary-foreground">{duration(stage.minHours, stage.minDays)}</span>
                                        </td>
                                        <td>
                                            <span className="text-sm text-secondary-foreground">{duration(stage.maxHours, stage.maxDays)}</span>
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

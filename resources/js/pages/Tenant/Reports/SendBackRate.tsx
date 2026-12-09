import { IconRepeat } from '@tabler/icons-react';
import { ExportButtons } from '@/components/reports/ExportButtons';
import { ReportCard, ReportEmpty, ShareBar } from '@/components/reports/ReportCard';
import { DateRangeFilters, ReportFilters } from '@/components/reports/ReportFilters';
import { ReportBody, ReportHeader } from '@/components/reports/ReportHeader';
import { DataTable, Th } from '@/components/ui/Table';
import { useTranslation } from '@/lib/i18n';
import { sendBackRate } from '@/routes/reports';
import { sendBackRate as exportRoute } from '@/routes/reports/export';
import type { SendBackRateProps } from '@/generated/data';

export default function SendBackRate({ dateFrom, dateTo, rows }: SendBackRateProps) {
    const { t } = useTranslation();

    return (
        <>
            <ReportHeader title={t('reports.send_back_rate.title')} description={t('reports.send_back_rate.description')} actions={<ExportButtons route={exportRoute} />} />
            <ReportBody>
                <ReportFilters action={sendBackRate.url()}>
                    <DateRangeFilters dateFrom={dateFrom} dateTo={dateTo} />
                </ReportFilters>

                <ReportCard title={t('reports.send_back_rate.card_title')} badge={t('reports.date_range', { from: dateFrom, to: dateTo })}>
                    {rows.length === 0 ? (
                        <ReportEmpty icon={IconRepeat} message={t('reports.send_back_rate.empty')} />
                    ) : (
                        <DataTable>
                            <thead>
                                <tr>
                                    <Th className="min-w-[180px]">{t('reports.send_back_rate.approver')}</Th>
                                    <Th className="min-w-[120px]">{t('reports.send_back_rate.total_reviews')}</Th>
                                    <Th className="min-w-[120px]">{t('reports.columns.sent_back')}</Th>
                                    <Th className="min-w-[150px]">{t('reports.send_back_rate.rate')}</Th>
                                </tr>
                            </thead>
                            <tbody>
                                {rows.map((row, index) => (
                                    <tr key={`${row.approverName ?? ''}-${index}`}>
                                        <td>
                                            <span className="text-sm font-medium text-mono">{row.approverName ?? '—'}</span>
                                        </td>
                                        <td>
                                            <span className="text-sm text-foreground">{row.totalActions}</span>
                                        </td>
                                        <td>
                                            <span className="text-sm text-warning font-medium">{row.sentBackCount}</span>
                                        </td>
                                        <td>
                                            <ShareBar
                                                percent={Math.min(row.rate, 100)}
                                                barClassName={row.rate > 30 ? 'bg-danger' : row.rate > 15 ? 'bg-warning' : 'bg-success'}
                                                label={
                                                    <span className={`text-sm font-semibold ${row.rate > 30 ? 'text-danger' : row.rate > 15 ? 'text-warning' : 'text-foreground'}`}>
                                                        {t('reports.percent', { value: row.rate })}
                                                    </span>
                                                }
                                            />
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

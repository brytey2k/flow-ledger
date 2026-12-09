import { IconArrowLeft, IconArrowRight, IconFileTextFilled } from '@tabler/icons-react';
import type { MouseEvent } from 'react';
import { ExportButtons } from '@/components/reports/ExportButtons';
import { ReportCard, ReportEmpty } from '@/components/reports/ReportCard';
import { ReportHeader } from '@/components/reports/ReportHeader';
import { STATUS_BADGES, humanize, translateOr } from '@/components/reports/reportFormat';
import { DataTable, Th } from '@/components/ui/Table';
import { useTranslation } from '@/lib/i18n';
import { breakdown as exportRoute } from '@/routes/reports/export';
import type { BreakdownProps } from '@/generated/data';

export default function Breakdown({ title, dateFrom, dateTo, rows, pagination }: BreakdownProps) {
    const { t } = useTranslation();
    const goBack = (event: MouseEvent<HTMLAnchorElement>): void => {
        event.preventDefault();
        window.history.back();
    };

    return (
        <>
            <ReportHeader
                title={title}
                description={t('reports.date_range', { from: dateFrom, to: dateTo })}
                descriptionClassName=""
                actions={
                    <div className="flex items-center gap-2">
                        <ExportButtons route={exportRoute} />
                        <a href="#" onClick={goBack} className="sgh-btn sgh-btn-light sgh-btn-sm">
                            <IconArrowLeft className="text-xs" aria-hidden /> {t('common.back')}
                        </a>
                    </div>
                }
            />

            <div className="sgh-container-fixed">
                <ReportCard title={t('reports.breakdown.card_title')} badge={t('reports.records', { count: pagination.total })} pagination={rows.length > 0 ? pagination : undefined}>
                    {rows.length === 0 ? (
                        <ReportEmpty icon={IconFileTextFilled} message={t('reports.breakdown.empty')} />
                    ) : (
                        <DataTable>
                            <thead>
                                <tr>
                                    <Th className="min-w-[60px]">{t('reports.columns.number')}</Th>
                                    <Th className="min-w-[160px]">{t('reports.columns.staff')}</Th>
                                    <Th className="min-w-[120px]">{t('reports.columns.department')}</Th>
                                    <Th className="min-w-[110px]">{t('reports.columns.branch')}</Th>
                                    <Th className="min-w-[80px]">{t('reports.columns.type')}</Th>
                                    <Th className="min-w-[130px]">{t('reports.columns.amount')}</Th>
                                    <Th className="min-w-[110px]">{t('reports.columns.status')}</Th>
                                    <Th className="min-w-[120px]">{t('reports.columns.date')}</Th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                {rows.map((row) => (
                                    <tr key={row.id}>
                                        <td>
                                            <span className="text-sm text-secondary-foreground">#{row.id}</span>
                                        </td>
                                        <td>
                                            <span className="text-sm font-medium text-mono">{row.staffName ?? '—'}</span>
                                        </td>
                                        <td>
                                            <span className="text-sm text-foreground">{row.departmentName ?? '—'}</span>
                                        </td>
                                        <td>
                                            <span className="text-sm text-foreground">{row.branchName ?? '—'}</span>
                                        </td>
                                        <td>
                                            <span className="sgh-badge sgh-badge-sm sgh-badge-outline">{translateOr(t, `reports.types.${row.type}`, humanize(row.type))}</span>
                                        </td>
                                        <td>
                                            <span className="text-sm font-semibold text-mono">
                                                {row.currencySymbol} {row.amount}
                                            </span>
                                        </td>
                                        <td>
                                            <span className={`sgh-badge sgh-badge-sm ${STATUS_BADGES[row.status] ?? 'sgh-badge-outline'}`}>
                                                {translateOr(t, `reports.statuses.${row.status}`, humanize(row.status))}
                                            </span>
                                        </td>
                                        <td>
                                            <span className="text-sm text-foreground">{row.date ?? '—'}</span>
                                        </td>
                                        <td>
                                            <a href={row.showUrl} className="sgh-btn sgh-btn-xs sgh-btn-light">
                                                {t('common.view')} <IconArrowRight className="text-xs" aria-hidden />
                                            </a>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </DataTable>
                    )}
                </ReportCard>
            </div>
        </>
    );
}

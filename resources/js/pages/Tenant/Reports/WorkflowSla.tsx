import { IconShieldCheckFilled } from '@tabler/icons-react';
import { ExportButtons } from '@/components/reports/ExportButtons';
import { ReportCard, ReportEmpty } from '@/components/reports/ReportCard';
import { DateRangeFilters, FilterField, ReportFilters, TypeFilter } from '@/components/reports/ReportFilters';
import { ReportBody, ReportHeader } from '@/components/reports/ReportHeader';
import { humanize, translateOr } from '@/components/reports/reportFormat';
import { DataTable, Th } from '@/components/ui/Table';
import { useFormatters } from '@/lib/format';
import { useTranslation } from '@/lib/i18n';
import { workflowSla } from '@/routes/reports';
import { workflowSla as exportRoute } from '@/routes/reports/export';
import type { WorkflowSlaProps } from '@/generated/data';

export default function WorkflowSla({ dateFrom, dateTo, slaDays, type, complianceRate, avgDays, total, compliantCount, requests }: WorkflowSlaProps) {
    const { t } = useTranslation();
    const { date } = useFormatters();

    return (
        <>
            <ReportHeader title={t('reports.workflow_sla.title')} description={t('reports.workflow_sla.description')} actions={<ExportButtons route={exportRoute} />} />
            <ReportBody>
                <ReportFilters action={workflowSla.url()}>
                    <DateRangeFilters dateFrom={dateFrom} dateTo={dateTo} />
                    <FilterField id="sla_days" label={t('reports.filters.sla_days')}>
                        <input id="sla_days" type="number" name="sla_days" defaultValue={slaDays} min="1" max="90" className="sgh-input sgh-input-sm w-28" />
                    </FilterField>
                    <TypeFilter type={type} />
                </ReportFilters>

                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div className="sgh-card p-5">
                        <div className="text-xs text-secondary-foreground mb-1">{t('reports.workflow_sla.compliance_rate')}</div>
                        <div className={`text-3xl font-bold ${complianceRate >= 80 ? 'text-success' : complianceRate >= 60 ? 'text-warning' : 'text-danger'}`}>
                            {t('reports.percent', { value: complianceRate })}
                        </div>
                        <div className="text-xs text-secondary-foreground mt-1">{t('reports.workflow_sla.within_target', { days: slaDays })}</div>
                    </div>
                    <div className="sgh-card p-5">
                        <div className="text-xs text-secondary-foreground mb-1">{t('reports.workflow_sla.average_time')}</div>
                        <div className="text-3xl font-bold text-mono">{t('reports.days_short', { value: avgDays })}</div>
                        <div className="text-xs text-secondary-foreground mt-1">{t('reports.workflow_sla.average_time_hint')}</div>
                    </div>
                    <div className="sgh-card p-5">
                        <div className="text-xs text-secondary-foreground mb-1">{t('reports.workflow_sla.total_requests')}</div>
                        <div className="text-3xl font-bold text-mono">{total}</div>
                        <div className="text-xs text-secondary-foreground mt-1">
                            {t('reports.workflow_sla.compliance_split', { compliant: compliantCount, over: total - compliantCount })}
                        </div>
                    </div>
                </div>

                <ReportCard title={t('reports.workflow_sla.card_title')}>
                    {requests.length === 0 ? (
                        <ReportEmpty icon={IconShieldCheckFilled} message={t('reports.workflow_sla.empty')} />
                    ) : (
                        <DataTable>
                            <thead>
                                <tr>
                                    <Th className="min-w-[60px]">{t('reports.columns.number')}</Th>
                                    <Th className="min-w-[150px]">{t('reports.columns.staff')}</Th>
                                    <Th className="min-w-[80px]">{t('reports.columns.type')}</Th>
                                    <Th className="min-w-[120px]">{t('reports.workflow_sla.submitted')}</Th>
                                    <Th className="min-w-[120px]">{t('reports.columns.approved')}</Th>
                                    <Th className="min-w-[100px]">{t('reports.workflow_sla.days_taken')}</Th>
                                    <Th className="min-w-[100px]">{t('reports.workflow_sla.sla')}</Th>
                                </tr>
                            </thead>
                            <tbody>
                                {requests.map((row) => (
                                    <tr key={row.id}>
                                        <td>
                                            <span className="text-sm text-secondary-foreground">#{row.id}</span>
                                        </td>
                                        <td>
                                            <span className="text-sm font-medium text-mono">{row.staffName ?? '—'}</span>
                                        </td>
                                        <td>
                                            <span className={`sgh-badge sgh-badge-sm ${row.type === 'advance' ? 'sgh-badge-primary' : 'sgh-badge-warning'}`}>
                                                {translateOr(t, `reports.types.${row.type}`, humanize(row.type))}
                                            </span>
                                        </td>
                                        <td>
                                            <span className="text-sm text-foreground">{row.submittedAt ? date(row.submittedAt) : '—'}</span>
                                        </td>
                                        <td>
                                            <span className="text-sm text-foreground">{row.approvedAt ? date(row.approvedAt) : '—'}</span>
                                        </td>
                                        <td>
                                            <span className={`text-sm font-semibold ${row.days > slaDays ? 'text-danger' : 'text-success'}`}>{t('reports.days_short', { value: row.days })}</span>
                                        </td>
                                        <td>
                                            {row.compliant ? (
                                                <span className="sgh-badge sgh-badge-sm sgh-badge-success">{t('reports.workflow_sla.on_time')}</span>
                                            ) : (
                                                <span className="sgh-badge sgh-badge-sm sgh-badge-danger">{t('reports.workflow_sla.over_target')}</span>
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

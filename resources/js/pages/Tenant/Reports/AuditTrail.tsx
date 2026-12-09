import { IconShieldFilled } from '@tabler/icons-react';
import { ExportButtons } from '@/components/reports/ExportButtons';
import { ReportCard, ReportEmpty } from '@/components/reports/ReportCard';
import { DateRangeFilters, ReportFilters, SelectFilter } from '@/components/reports/ReportFilters';
import { ReportBody, ReportHeader } from '@/components/reports/ReportHeader';
import { humanize, translateOr } from '@/components/reports/reportFormat';
import { DataTable, Th } from '@/components/ui/Table';
import { useFormatters } from '@/lib/format';
import { useTranslation } from '@/lib/i18n';
import { auditTrail } from '@/routes/reports';
import { auditTrail as exportRoute } from '@/routes/reports/export';
import type { AuditTrailProps } from '@/generated/data';

/** Each decision's badge colour. */
const ACTION_BADGES: Record<string, string> = {
    approve: 'sgh-badge-success',
    send_back: 'sgh-badge-warning',
    reject: 'sgh-badge-danger',
};

export default function AuditTrail({ dateFrom, dateTo, action, actionTypes, actions, pagination }: AuditTrailProps) {
    const { t } = useTranslation();
    const { date, time } = useFormatters();
    const actionLabel = (value: string): string => translateOr(t, `reports.audit_trail.actions.${value}`, humanize(value));

    return (
        <>
            <ReportHeader title={t('reports.audit_trail.title')} description={t('reports.audit_trail.description')} actions={<ExportButtons route={exportRoute} />} />
            <ReportBody>
                <ReportFilters action={auditTrail.url()}>
                    <DateRangeFilters dateFrom={dateFrom} dateTo={dateTo} />
                    <SelectFilter
                        name="action"
                        label={t('reports.filters.action')}
                        value={action}
                        allLabel={t('reports.filters.all_actions')}
                        options={actionTypes.map((value) => ({ value, label: actionLabel(value) }))}
                    />
                </ReportFilters>

                <ReportCard title={t('reports.audit_trail.card_title')} badge={t('reports.records', { count: pagination.total })} pagination={actions.length > 0 ? pagination : undefined}>
                    {actions.length === 0 ? (
                        <ReportEmpty icon={IconShieldFilled} message={t('reports.audit_trail.empty')} />
                    ) : (
                        <DataTable>
                            <thead>
                                <tr>
                                    <Th className="min-w-[60px]">{t('reports.columns.request')}</Th>
                                    <Th className="min-w-[160px]">{t('reports.columns.stage')}</Th>
                                    <Th className="min-w-[150px]">{t('reports.audit_trail.actioned_by')}</Th>
                                    <Th className="min-w-[110px]">{t('reports.filters.action')}</Th>
                                    <Th className="min-w-[220px]">{t('reports.audit_trail.comment')}</Th>
                                    <Th className="min-w-[140px]">{t('reports.audit_trail.date_time')}</Th>
                                </tr>
                            </thead>
                            <tbody>
                                {actions.map((row) => (
                                    <tr key={row.id}>
                                        <td>
                                            <span className="text-sm text-secondary-foreground">#{row.requestId ?? '—'}</span>
                                        </td>
                                        <td>
                                            <span className="text-sm text-foreground">{row.stageName ?? '—'}</span>
                                        </td>
                                        <td>
                                            <span className="text-sm font-medium text-mono">{row.userName ?? '—'}</span>
                                        </td>
                                        <td>
                                            <span className={`sgh-badge sgh-badge-sm ${ACTION_BADGES[row.action] ?? 'sgh-badge-outline'}`}>{actionLabel(row.action)}</span>
                                        </td>
                                        <td>
                                            <span className="text-sm text-secondary-foreground">{row.comment ?? '—'}</span>
                                        </td>
                                        <td>
                                            <span className="text-sm text-foreground">{row.createdAt ? `${date(row.createdAt)} ${time(row.createdAt)}` : '—'}</span>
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

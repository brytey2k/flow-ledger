import { IconShieldCheckFilled } from '@tabler/icons-react';
import { ExportButtons } from '@/components/reports/ExportButtons';
import { ReportCard, ReportEmpty } from '@/components/reports/ReportCard';
import { ReportBody, ReportHeader } from '@/components/reports/ReportHeader';
import { humanize, translateOr } from '@/components/reports/reportFormat';
import { DataTable, Th } from '@/components/ui/Table';
import { useFormatters } from '@/lib/format';
import { useTranslation } from '@/lib/i18n';
import { pendingRequestsAging as exportRoute } from '@/routes/reports/export';
import type { PendingRequestsAgingProps } from '@/generated/data';

/** Each aging bucket's badge and number colour. */
const BUCKET_STYLES: Record<string, { badge: string; text: string }> = {
    '0_3': { badge: 'sgh-badge-success', text: 'text-success' },
    '4_7': { badge: 'sgh-badge-warning', text: 'text-warning' },
    '8_14': { badge: 'sgh-badge-danger', text: 'text-danger' },
    '15_plus': { badge: 'sgh-badge-danger', text: 'text-danger' },
};

export default function PendingRequestsAging({ buckets, stages }: PendingRequestsAgingProps) {
    const { t } = useTranslation();
    const { date } = useFormatters();
    const bucketLabel = (key: string): string => t(`reports.pending_requests_aging.buckets.${key}`);

    return (
        <>
            <ReportHeader
                title={t('reports.pending_requests_aging.title')}
                description={t('reports.pending_requests_aging.description')}
                actions={<ExportButtons route={exportRoute} />}
            />
            <ReportBody>
                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    {buckets.map((bucket) => (
                        <div key={bucket.key} className="sgh-card p-5">
                            <div className="flex items-center justify-between mb-2">
                                <span className="text-sm text-secondary-foreground">{bucketLabel(bucket.key)}</span>
                                <span className={`sgh-badge sgh-badge-sm ${BUCKET_STYLES[bucket.key]?.badge}`}>{t('reports.pending_requests_aging.waiting')}</span>
                            </div>
                            <div className={`text-2xl font-semibold ${BUCKET_STYLES[bucket.key]?.text}`}>{bucket.count}</div>
                            <div className="text-xs text-secondary-foreground mt-1">{t('reports.pending_requests_aging.pending_stages')}</div>
                        </div>
                    ))}
                </div>

                <ReportCard title={t('reports.pending_requests_aging.card_title')} badge={t('reports.pending_requests_aging.active_count', { count: stages.length })}>
                    {stages.length === 0 ? (
                        <ReportEmpty
                            icon={IconShieldCheckFilled}
                            iconClassName="text-5xl text-success mb-3"
                            message={t('reports.pending_requests_aging.empty_heading')}
                            messageClassName="text-sm font-medium text-foreground"
                            hint={t('reports.pending_requests_aging.empty_subtext')}
                        />
                    ) : (
                        <DataTable>
                            <thead>
                                <tr>
                                    <Th className="min-w-[60px]">{t('reports.columns.request')}</Th>
                                    <Th className="min-w-[100px]">{t('reports.columns.type')}</Th>
                                    <Th className="min-w-[150px]">{t('reports.columns.staff')}</Th>
                                    <Th className="min-w-[130px]">{t('reports.columns.branch')}</Th>
                                    <Th className="min-w-[160px]">{t('reports.columns.stage')}</Th>
                                    <Th className="min-w-[120px]">{t('reports.pending_requests_aging.waiting_since')}</Th>
                                    <Th className="min-w-[100px]">{t('reports.pending_requests_aging.days_waiting')}</Th>
                                    <Th className="min-w-[100px]">{t('reports.pending_requests_aging.aging')}</Th>
                                </tr>
                            </thead>
                            <tbody>
                                {stages.map((row) => (
                                    <tr key={row.id}>
                                        <td>
                                            <span className="text-sm text-secondary-foreground">#{row.requestId ?? '—'}</span>
                                        </td>
                                        <td>
                                            <span className={`sgh-badge sgh-badge-sm ${row.isRetirement ? 'sgh-badge-success' : 'sgh-badge-primary'}`}>
                                                {row.isRetirement
                                                    ? t('reports.types.retirement')
                                                    : translateOr(t, `reports.types.${row.requestType ?? 'request'}`, humanize(row.requestType ?? 'request'))}
                                            </span>
                                        </td>
                                        <td>
                                            <span className="text-sm font-medium text-mono">{row.staffName ?? '—'}</span>
                                        </td>
                                        <td>
                                            <span className="text-sm text-foreground">{row.branchName ?? '—'}</span>
                                        </td>
                                        <td>
                                            <span className="text-sm text-foreground">{row.stageName ?? '—'}</span>
                                        </td>
                                        <td>
                                            <span className="text-sm text-foreground">{row.startedAt ? date(row.startedAt) : '—'}</span>
                                        </td>
                                        <td>
                                            <span className={`text-sm font-semibold ${row.days > 7 ? 'text-danger' : 'text-foreground'}`}>{row.days}</span>
                                        </td>
                                        <td>
                                            <span className={`sgh-badge sgh-badge-sm ${BUCKET_STYLES[row.bucket]?.badge}`}>{bucketLabel(row.bucket)}</span>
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

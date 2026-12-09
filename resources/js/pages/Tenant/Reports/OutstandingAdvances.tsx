import { IconShieldCheckFilled } from '@tabler/icons-react';
import { ExportButtons } from '@/components/reports/ExportButtons';
import { ReportCard, ReportEmpty } from '@/components/reports/ReportCard';
import { BranchFilter, ReportFilters } from '@/components/reports/ReportFilters';
import { ReportBody, ReportHeader } from '@/components/reports/ReportHeader';
import { DataTable, Th } from '@/components/ui/Table';
import { useFormatters } from '@/lib/format';
import { useTranslation } from '@/lib/i18n';
import { outstandingAdvances } from '@/routes/reports';
import { outstandingAdvances as exportRoute } from '@/routes/reports/export';
import type { OutstandingAdvancesProps } from '@/generated/data';

/** Each aging bucket's badge colour. */
const BUCKET_BADGES: Record<string, string> = {
    '0_30': 'sgh-badge-success',
    '31_60': 'sgh-badge-warning',
    '61_plus': 'sgh-badge-danger',
};

export default function OutstandingAdvances({ branches, branchId, buckets, advances }: OutstandingAdvancesProps) {
    const { t } = useTranslation();
    const { date } = useFormatters();
    const bucketLabel = (key: string): string => t(`reports.outstanding_advances.buckets.${key}`);

    return (
        <>
            <ReportHeader
                title={t('reports.outstanding_advances.title')}
                description={t('reports.outstanding_advances.description')}
                actions={<ExportButtons route={exportRoute} />}
            />
            <ReportBody>
                <ReportFilters action={outstandingAdvances.url()}>
                    <BranchFilter branches={branches} branchId={branchId} />
                </ReportFilters>

                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    {buckets.map((bucket) => (
                        <div key={bucket.key} className="sgh-card p-5">
                            <div className="flex items-center justify-between mb-2">
                                <span className="text-sm text-secondary-foreground">{bucketLabel(bucket.key)}</span>
                                <span className={`sgh-badge sgh-badge-sm ${BUCKET_BADGES[bucket.key]}`}>{t('reports.outstanding_advances.aging')}</span>
                            </div>
                            <div className="text-2xl font-semibold text-mono">{bucket.count}</div>
                            <div className="text-xs text-secondary-foreground mt-1">{t('reports.outstanding_advances.bucket_total', { amount: bucket.total ?? '0.00' })}</div>
                        </div>
                    ))}
                </div>

                <ReportCard title={t('reports.outstanding_advances.title')} badge={t('reports.advances_count', { count: advances.length })}>
                    {advances.length === 0 ? (
                        <ReportEmpty
                            icon={IconShieldCheckFilled}
                            iconClassName="text-5xl text-success mb-3"
                            message={t('reports.outstanding_advances.empty_heading')}
                            messageClassName="text-sm font-medium text-foreground"
                            hint={t('reports.outstanding_advances.empty_subtext')}
                        />
                    ) : (
                        <DataTable>
                            <thead>
                                <tr>
                                    <Th className="min-w-[60px]">{t('reports.columns.number')}</Th>
                                    <Th className="min-w-[160px]">{t('reports.columns.staff')}</Th>
                                    <Th className="min-w-[130px]">{t('reports.columns.branch')}</Th>
                                    <Th className="min-w-[130px]">{t('reports.columns.department')}</Th>
                                    <Th className="min-w-[120px]">{t('reports.columns.amount')}</Th>
                                    <Th className="min-w-[120px]">{t('reports.columns.disbursed_on')}</Th>
                                    <Th className="min-w-[100px]">{t('reports.outstanding_advances.days_outstanding')}</Th>
                                    <Th className="min-w-[110px]">{t('reports.outstanding_advances.aging')}</Th>
                                </tr>
                            </thead>
                            <tbody>
                                {advances.map((advance) => (
                                    <tr key={advance.id}>
                                        <td>
                                            <span className="text-sm text-secondary-foreground">#{advance.id}</span>
                                        </td>
                                        <td>
                                            <span className="text-sm font-medium text-mono">{advance.staffName ?? '—'}</span>
                                        </td>
                                        <td>
                                            <span className="text-sm text-foreground">{advance.branchName ?? '—'}</span>
                                        </td>
                                        <td>
                                            <span className="text-sm text-foreground">{advance.departmentName ?? '—'}</span>
                                        </td>
                                        <td>
                                            <span className="text-sm font-medium text-mono">
                                                {advance.currencySymbol} {advance.amount}
                                            </span>
                                        </td>
                                        <td>
                                            <span className="text-sm text-foreground">{advance.disbursedAt ? date(advance.disbursedAt) : '—'}</span>
                                        </td>
                                        <td>
                                            <span className="text-sm font-semibold text-mono">{advance.days}</span>
                                        </td>
                                        <td>
                                            <span className={`sgh-badge sgh-badge-sm ${BUCKET_BADGES[advance.bucket]}`}>{bucketLabel(advance.bucket)}</span>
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

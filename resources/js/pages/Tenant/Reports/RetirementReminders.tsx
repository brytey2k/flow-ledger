import { IconShieldCheckFilled } from '@tabler/icons-react';
import { ExportButtons } from '@/components/reports/ExportButtons';
import { ReportCard, ReportEmpty } from '@/components/reports/ReportCard';
import { BranchFilter, DateRangeFilters, ReportFilters } from '@/components/reports/ReportFilters';
import { ReportBody, ReportHeader } from '@/components/reports/ReportHeader';
import { DataTable, Th } from '@/components/ui/Table';
import { useFormatters } from '@/lib/format';
import { useTranslation } from '@/lib/i18n';
import { retirementReminders } from '@/routes/reports';
import { retirementReminders as exportRoute } from '@/routes/reports/export';
import type { RetirementRemindersProps } from '@/generated/data';

export default function RetirementReminders({ dateFrom, dateTo, branches, branchId, rows, totalReminders, totalOutstanding }: RetirementRemindersProps) {
    const { t } = useTranslation();
    const { date, number } = useFormatters();

    return (
        <>
            <ReportHeader
                title={t('reports.retirement_reminders.title')}
                description={t('reports.retirement_reminders.description')}
                actions={<ExportButtons route={exportRoute} />}
            />
            <ReportBody>
                <ReportFilters action={retirementReminders.url()}>
                    <DateRangeFilters dateFrom={dateFrom} dateTo={dateTo} />
                    <BranchFilter branches={branches} branchId={branchId} />
                </ReportFilters>

                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <SummaryTile
                        label={t('reports.retirement_reminders.advances_with_reminders')}
                        badge={t('reports.retirement_reminders.overdue')}
                        badgeClassName="sgh-badge-warning"
                        value={rows.length}
                        hint={t('reports.retirement_reminders.in_selected_period')}
                    />
                    <SummaryTile
                        label={t('reports.retirement_reminders.total_reminders')}
                        badge={t('reports.retirement_reminders.count')}
                        badgeClassName="sgh-badge-outline"
                        value={number(totalReminders)}
                        hint={t('reports.retirement_reminders.across_all_advances')}
                    />
                    <SummaryTile
                        label={t('reports.retirement_reminders.total_outstanding')}
                        badge={t('reports.retirement_reminders.amount')}
                        badgeClassName="sgh-badge-danger"
                        value={totalOutstanding}
                        hint={t('reports.retirement_reminders.sum_of_advances')}
                    />
                </div>

                <ReportCard title={t('reports.retirement_reminders.card_title')} badge={t('reports.advances_count', { count: rows.length })}>
                    {rows.length === 0 ? (
                        <ReportEmpty
                            icon={IconShieldCheckFilled}
                            iconClassName="text-5xl text-success mb-3"
                            message={t('reports.retirement_reminders.empty_heading')}
                            messageClassName="text-sm font-medium text-foreground"
                            hint={t('reports.retirement_reminders.empty_subtext')}
                        />
                    ) : (
                        <DataTable>
                            <thead>
                                <tr>
                                    <Th className="min-w-[160px]">{t('reports.columns.staff')}</Th>
                                    <Th className="min-w-[130px]">{t('reports.columns.branch')}</Th>
                                    <Th className="min-w-[120px]">{t('reports.columns.amount')}</Th>
                                    <Th className="min-w-[120px]">{t('reports.columns.disbursed_on')}</Th>
                                    <Th className="min-w-[110px]">{t('reports.retirement_reminders.days_overdue')}</Th>
                                    <Th className="min-w-[130px]">{t('reports.retirement_reminders.reminders_sent')}</Th>
                                    <Th className="min-w-[130px]">{t('reports.retirement_reminders.last_reminder')}</Th>
                                </tr>
                            </thead>
                            <tbody>
                                {rows.map((row) => (
                                    <tr key={row.paymentRequestId}>
                                        <td>
                                            <span className="text-sm font-medium text-mono">{row.staffName}</span>
                                        </td>
                                        <td>
                                            <span className="text-sm text-foreground">{row.branchName}</span>
                                        </td>
                                        <td>
                                            <span className="text-sm font-medium text-mono">{row.amount}</span>
                                        </td>
                                        <td>
                                            <span className="text-sm text-foreground">{row.disbursedAt ? date(row.disbursedAt) : '—'}</span>
                                        </td>
                                        <td>
                                            <span
                                                className={`sgh-badge sgh-badge-sm ${row.daysOverdue > 60 ? 'sgh-badge-danger' : row.daysOverdue > 30 ? 'sgh-badge-warning' : 'sgh-badge-outline'}`}
                                            >
                                                {t('reports.retirement_reminders.days', { count: row.daysOverdue })}
                                            </span>
                                        </td>
                                        <td>
                                            <span className="sgh-badge sgh-badge-sm sgh-badge-primary">{row.reminderCount}</span>
                                        </td>
                                        <td>
                                            <span className="text-sm text-foreground">{row.lastReminderDate ? date(row.lastReminderDate) : '—'}</span>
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

function SummaryTile({ label, badge, badgeClassName, value, hint }: { label: string; badge: string; badgeClassName: string; value: string | number; hint: string }) {
    return (
        <div className="sgh-card p-5">
            <div className="flex items-center justify-between mb-2">
                <span className="text-sm text-secondary-foreground">{label}</span>
                <span className={`sgh-badge sgh-badge-sm ${badgeClassName}`}>{badge}</span>
            </div>
            <div className="text-2xl font-semibold text-mono">{value}</div>
            <div className="text-xs text-secondary-foreground mt-1">{hint}</div>
        </div>
    );
}

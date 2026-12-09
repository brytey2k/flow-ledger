import { Head, Link } from '@inertiajs/react';
import { IconAlertTriangleFilled, IconArrowRight, IconChartLine, IconCircleCheckFilled, IconClockFilled, IconCurrencyDollar } from '@tabler/icons-react';
import type { ReactNode } from 'react';
import { Card } from '@/components/ui/Card';
import { PageBody, PageHeader } from '@/components/ui/PageHeader';
import { useFormatters } from '@/lib/format';
import { useTranslation } from '@/lib/i18n';
import { index as approvalsIndex } from '@/routes/approvals';
import { index as cashThresholdsIndex } from '@/routes/cash-balance-thresholds';
import { index as disbursementsIndex } from '@/routes/disbursements';
import type { DashboardProps, DashboardSpendRowData } from '@/generated/data';

export default function Index({ today, lowCashBranches, summary, workload, approvalAging, monthlySpend, topSpendingBranches }: DashboardProps) {
    const { t } = useTranslation();
    const { date } = useFormatters();

    return (
        <>
            <Head title={t('dashboard.title')} />
            <PageHeader
                title={t('dashboard.title')}
                subtitle={t('dashboard.welcome')}
                actions={<span className="text-sm text-muted-foreground">{date(today)}</span>}
            />
            <PageBody>
                {lowCashBranches.length > 0 && (
                    <Card
                        title={
                            <>
                                <IconAlertTriangleFilled className="text-warning mr-2" aria-hidden />
                                {t('cash_balance.alert_widget_title')}
                            </>
                        }
                        contentClassName="p-5 lg:p-7.5"
                    >
                        <div className="grid gap-3">
                            {lowCashBranches.map((branch) => (
                                <div key={branch.id} className="flex items-center justify-between rounded-lg border border-warning/30 bg-warning/10 p-4">
                                    <div>
                                        <div className="font-medium text-foreground">{branch.name}</div>
                                        <div className="text-sm text-muted-foreground">
                                            {t('cash_balance.current_balance')}:{' '}
                                            <span className="font-medium text-warning">
                                                {branch.currencySymbol} {branch.balance}{' '}
                                            </span>
                                            · {t('cash_balance.threshold')}:{' '}
                                            <span className="font-medium">
                                                {branch.currencySymbol} {branch.threshold}
                                            </span>
                                        </div>
                                    </div>
                                    <Link href={cashThresholdsIndex()} className="sgh-btn sgh-btn-sm sgh-btn-ghost text-primary" aria-label={t('cash_balance.title')}>
                                        <IconArrowRight aria-hidden />
                                    </Link>
                                </div>
                            ))}
                        </div>
                    </Card>
                )}

                <div className="flex flex-col gap-5 md:flex-row lg:gap-7.5">
                    <StatTile
                        label={t('dashboard.pending_approvals')}
                        icon={<IconCircleCheckFilled className="text-lg text-primary" aria-hidden />}
                        value={summary.pendingApprovals}
                        footer={
                            <Link href={approvalsIndex()} className="text-sm text-primary hover:underline">
                                {t('dashboard.review_queue')}
                            </Link>
                        }
                    />
                    <StatTile
                        label={t('dashboard.pending_disbursements')}
                        icon={<IconCurrencyDollar className="text-lg text-blue-500" aria-hidden />}
                        value={summary.pendingDisbursements}
                        footer={
                            <Link href={disbursementsIndex()} className="text-sm text-primary hover:underline">
                                {t('dashboard.take_action')}
                            </Link>
                        }
                    />
                    <StatTile
                        label={t('dashboard.disbursed_30d')}
                        icon={<IconChartLine className="text-lg text-green-500" aria-hidden />}
                        value={summary.disbursedTotal30d}
                        footer={
                            <span className="text-sm text-muted-foreground">
                                {t('dashboard.requests_created_30d')}: {summary.requestsCreated30d}
                            </span>
                        }
                    />
                    <StatTile
                        label={t('dashboard.overdue_advances')}
                        icon={<IconClockFilled className="text-lg text-danger" aria-hidden />}
                        value={summary.overdueAdvances}
                        footer={
                            <span className="text-sm text-muted-foreground">
                                {t('dashboard.send_back_rate_30d')}: {summary.sendBackRate30d}%
                            </span>
                        }
                    />
                </div>

                <div className="grid gap-5 lg:grid-cols-2 lg:gap-7.5">
                    <Card title={t('dashboard.personal_workload')} contentClassName="p-5">
                        <div className="space-y-3 text-sm">
                            <CountRow label={t('dashboard.my_draft_requests')} count={workload.draftRequests} />
                            <CountRow label={t('dashboard.my_in_workflow_requests')} count={workload.inWorkflowRequests} />
                            <CountRow label={t('dashboard.my_draft_retirements')} count={workload.draftRetirements} />
                        </div>
                    </Card>

                    <Card title={t('dashboard.approval_aging')} contentClassName="p-5">
                        <div className="space-y-3 text-sm">
                            {approvalAging.map((bucket) => (
                                <CountRow key={bucket.label} label={bucket.label} count={bucket.count} />
                            ))}
                        </div>
                    </Card>
                </div>

                <div className="grid gap-5 lg:grid-cols-2 lg:gap-7.5">
                    <SpendCard title={t('dashboard.monthly_spend_trend')} rows={monthlySpend} />
                    <SpendCard title={t('dashboard.top_spending_branches_30d')} rows={topSpendingBranches} />
                </div>
            </PageBody>
        </>
    );
}

/**
 * One of the four tiles in the dashboard's stat row.
 */
function StatTile({ label, icon, value, footer }: { label: string; icon: ReactNode; value: ReactNode; footer: ReactNode }) {
    return (
        <div className="sgh-card md:flex-1">
            <div className="sgh-card-content flex flex-col gap-2 p-5">
                <div className="flex items-center justify-between">
                    <span className="text-sm font-medium text-muted-foreground">{label}</span>
                    {icon}
                </div>
                <div className="flex flex-col gap-1">
                    <span className="text-3xl font-semibold">{value}</span>
                    {footer}
                </div>
            </div>
        </div>
    );
}

function CountRow({ label, count }: { label: string; count: number }) {
    return (
        <div className="flex items-center justify-between">
            <span className="text-muted-foreground">{label}</span>
            <span className="font-semibold">{count}</span>
        </div>
    );
}

/**
 * A card listing sums of disbursements (with how many there were), or "No data yet" when there are none.
 */
function SpendCard({ title, rows }: { title: string; rows: DashboardSpendRowData[] }) {
    const { t } = useTranslation();

    return (
        <Card title={title} contentClassName="p-5">
            <div className="space-y-2 text-sm">
                {rows.length === 0 ? (
                    <div className="text-muted-foreground">{t('dashboard.no_data')}</div>
                ) : (
                    rows.map((row) => (
                        <div key={row.label} className="flex items-center justify-between">
                            <span className="text-muted-foreground">{row.label}</span>
                            <span className="font-semibold">
                                {row.total} <span className="text-xs text-muted-foreground">({row.count})</span>
                            </span>
                        </div>
                    ))
                )}
            </div>
        </Card>
    );
}

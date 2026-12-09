import { Head, Link } from '@inertiajs/react';
import {
    IconArrowLeft,
    IconArrowRight,
    IconArrowsDiagonal,
    IconBellFilled,
    IconBuildingBank,
    IconCalculatorFilled,
    IconChartLine,
    IconChartPieFilled,
    IconCircleXFilled,
    IconClockFilled,
    IconHourglassFilled,
    IconLayoutGridFilled,
    IconRepeat,
    IconShieldCheckFilled,
    IconShieldFilled,
    IconTrophyFilled,
    type Icon,
} from '@tabler/icons-react';
import type { RouteDefinition } from '@/wayfinder';
import { useTranslation } from '@/lib/i18n';
import {
    approvalTurnaround,
    auditTrail,
    cashCount,
    cashPosition,
    deniedCancelled,
    disbursementRegister,
    expenditureSummary,
    outstandingAdvances,
    pendingRequestsAging,
    requestsByStatus,
    retirementReminders,
    retirementTurnaround,
    retirementVariance,
    sendBackRate,
    spendTrend,
    topSpenders,
    workflowSla,
} from '@/routes/reports';

type ReportLink = {
    /** The report's key under `reports.cards`. */
    key: string;
    title: string;
    href: RouteDefinition<'get'>;
    icon: Icon;
    /** The tile behind the icon and the icon's colour. */
    tone: { bg: string; text: string };
};

type Section = { title: string; grid: string; reports: ReportLink[] };

const primary = { bg: 'bg-primary/10', text: 'text-primary' };
const warning = { bg: 'bg-warning/10', text: 'text-warning' };
const success = { bg: 'bg-success/10', text: 'text-success' };
const info = { bg: 'bg-info/10', text: 'text-info' };
const danger = { bg: 'bg-danger/10', text: 'text-danger' };
const neutral = { bg: 'bg-neutral/10', text: 'text-foreground' };

export default function Index() {
    const { t } = useTranslation();

    const sections: Section[] = [
        {
            title: t('reports.sections.financial'),
            grid: 'grid gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5',
            reports: [
                { key: 'expenditure_summary', title: t('reports.expenditure_summary.title'), href: expenditureSummary(), icon: IconChartPieFilled, tone: primary },
                { key: 'outstanding_advances', title: t('reports.outstanding_advances.title'), href: outstandingAdvances(), icon: IconClockFilled, tone: warning },
                { key: 'cash_position', title: t('reports.cash_position.title'), href: cashPosition(), icon: IconCalculatorFilled, tone: success },
                { key: 'disbursement_register', title: t('reports.disbursement_register.title'), href: disbursementRegister(), icon: IconBuildingBank, tone: info },
                { key: 'retirement_reminders', title: t('reports.retirement_reminders.title'), href: retirementReminders(), icon: IconBellFilled, tone: warning },
                { key: 'retirement_variance', title: t('reports.retirement_variance.title'), href: retirementVariance(), icon: IconArrowsDiagonal, tone: success },
                { key: 'cash_count', title: t('reports.cash_count.title'), href: cashCount(), icon: IconCalculatorFilled, tone: primary },
            ],
        },
        {
            title: t('reports.sections.process'),
            grid: 'grid gap-5 sm:grid-cols-2 lg:grid-cols-2 xl:grid-cols-3',
            reports: [
                { key: 'approval_turnaround', title: t('reports.approval_turnaround.title'), href: approvalTurnaround(), icon: IconRepeat, tone: primary },
                { key: 'pending_requests_aging', title: t('reports.pending_requests_aging.title'), href: pendingRequestsAging(), icon: IconHourglassFilled, tone: warning },
                { key: 'send_back_rate', title: t('reports.send_back_rate.title'), href: sendBackRate(), icon: IconArrowLeft, tone: danger },
            ],
        },
        {
            title: t('reports.sections.compliance'),
            grid: 'grid gap-5 sm:grid-cols-2 lg:grid-cols-2 xl:grid-cols-4',
            reports: [
                { key: 'audit_trail', title: t('reports.audit_trail.title'), href: auditTrail(), icon: IconShieldFilled, tone: neutral },
                { key: 'requests_by_status', title: t('reports.requests_by_status.title'), href: requestsByStatus(), icon: IconLayoutGridFilled, tone: info },
                { key: 'denied_cancelled', title: t('reports.card_titles.denied_cancelled'), href: deniedCancelled(), icon: IconCircleXFilled, tone: danger },
                { key: 'retirement_turnaround', title: t('reports.retirement_turnaround.title'), href: retirementTurnaround(), icon: IconRepeat, tone: primary },
            ],
        },
        {
            title: t('reports.sections.executive'),
            grid: 'grid gap-5 sm:grid-cols-2 lg:grid-cols-2 xl:grid-cols-3',
            reports: [
                { key: 'workflow_sla', title: t('reports.workflow_sla.title'), href: workflowSla(), icon: IconShieldCheckFilled, tone: success },
                { key: 'spend_trend', title: t('reports.spend_trend.title'), href: spendTrend(), icon: IconChartLine, tone: primary },
                { key: 'top_spenders', title: t('reports.top_spenders.title'), href: topSpenders(), icon: IconTrophyFilled, tone: warning },
            ],
        },
    ];

    return (
        <>
            <Head title={t('reports.title')} />
            <div className="sgh-container-fixed">
                <div className="flex flex-wrap items-center justify-between gap-5 pb-7.5 lg:items-end">
                    <div className="flex flex-col justify-center gap-2">
                        <h1 className="text-xl font-medium leading-none text-mono">{t('reports.title')}</h1>
                        <div className="flex items-center gap-2 text-sm font-normal text-secondary-foreground">{t('reports.subtitle')}</div>
                    </div>
                </div>
            </div>

            <div className="sgh-container-fixed">
                <div className="grid gap-5 lg:gap-7.5">
                    {sections.map((section) => (
                        <div key={section.title}>
                            <h2 className="text-base font-semibold text-mono mb-4">{section.title}</h2>
                            <div className={section.grid}>
                                {section.reports.map(({ key, title, href, icon: ReportIcon, tone }) => (
                                    <Link key={key} href={href} className="sgh-card sgh-card-hover p-5 flex flex-col gap-3 transition-shadow hover:shadow-md">
                                        <div className="flex items-center gap-3">
                                            <div className={`flex size-10 items-center justify-center rounded-lg ${tone.bg}`}>
                                                <ReportIcon className={`text-xl ${tone.text}`} aria-hidden />
                                            </div>
                                            <h3 className="text-sm font-semibold text-mono">{title}</h3>
                                        </div>
                                        <p className="text-xs text-secondary-foreground leading-relaxed">{t(`reports.cards.${key}`)}</p>
                                        <span className="text-xs font-medium text-primary flex items-center gap-1">
                                            {t('reports.view_report')} <IconArrowRight className="text-xs" aria-hidden />
                                        </span>
                                    </Link>
                                ))}
                            </div>
                        </div>
                    ))}
                </div>
            </div>
        </>
    );
}

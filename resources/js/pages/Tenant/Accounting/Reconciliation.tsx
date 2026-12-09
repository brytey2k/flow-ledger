import { Form, Head, Link, router } from '@inertiajs/react';
import { IconInfoSquareRoundedFilled, IconListDetails, IconRefresh } from '@tabler/icons-react';
import type { ReactNode } from 'react';
import { PageHeader } from '@/components/ui/PageHeader';
import { Th } from '@/components/ui/Table';
import { useFormatters } from '@/lib/format';
import { useTranslation } from '@/lib/i18n';
import { index as cashbook } from '@/routes/cashbook';
import { index as postings, reconcile, reconciliation } from '@/routes/ledger-postings';
import type { LedgerReconciliationShowProps, ReconciliationDifferenceData, ReconciliationReportData } from '@/generated/data';

export default function Reconciliation({ months, month, notice, report, canReconcile, reconcileAvailable }: LedgerReconciliationShowProps) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('accounting.reconciliation.title')} />
            <PageHeader
                title={t('accounting.reconciliation.title')}
                subtitle={t('accounting.reconciliation.subtitle')}
                actions={
                    <>
                        <Link href={postings()} className="sgh-btn sgh-btn-outline">
                            <IconListDetails aria-hidden />
                            {t('accounting.postings.title')}
                        </Link>
                        {canReconcile && (
                            <Form action={reconcile()} options={{ preserveScroll: true }}>
                                {({ processing }) => (
                                    <>
                                        <input type="hidden" name="month" value={month} />
                                        <button type="submit" className="sgh-btn sgh-btn-primary" disabled={!reconcileAvailable || processing}>
                                            <IconRefresh aria-hidden />
                                            {t('accounting.reconciliation.reconcile_now')}
                                        </button>
                                    </>
                                )}
                            </Form>
                        )}
                    </>
                }
            />

            <div className="sgh-container-fixed">
                <form className="mb-5 flex flex-wrap items-end gap-2.5" onSubmit={(event) => event.preventDefault()}>
                    <div className="flex flex-col gap-1">
                        <label htmlFor="month" className="sgh-form-label">
                            {t('accounting.reconciliation.month')}
                        </label>
                        <select
                            id="month"
                            name="month"
                            className="sgh-select min-w-[200px]"
                            value={month}
                            onChange={(event) => router.get(reconciliation.url({ query: { month: event.target.value } }))}
                        >
                            {months.map((option) => (
                                <option key={option.value} value={option.value}>
                                    {option.label}
                                </option>
                            ))}
                        </select>
                    </div>
                </form>

                <div className={`sgh-alert sgh-alert-light sgh-alert-${notice.tone} mb-5`}>
                    <span className="sgh-alert-icon">
                        <IconInfoSquareRoundedFilled className="text-xl" aria-hidden />
                    </span>
                    <div className="sgh-alert-content">
                        <div className="sgh-alert-description">
                            {notice.message}
                            {notice.ranAt !== null && (
                                <>
                                    {' '}
                                    <span className="text-muted-foreground">{notice.ranAt}</span>
                                </>
                            )}
                        </div>
                    </div>
                </div>

                {report !== null && <Report report={report} />}
            </div>
        </>
    );
}

function Report({ report }: { report: ReconciliationReportData }) {
    const { t, tChoice } = useTranslation();

    return (
        <>
            <div className="sgh-card sgh-card-grid mb-5">
                <div className="sgh-card-header">
                    <h3 className="sgh-card-title">{t('accounting.reconciliation.totals_card')}</h3>
                </div>
                <ReportTable>
                    <thead>
                        <tr>
                            <Th className="min-w-[90px]">{t('accounting.reconciliation.columns.currency')}</Th>
                            <Th className="min-w-[150px] text-end">{t('accounting.reconciliation.columns.flow_ledger')}</Th>
                            <Th className="min-w-[150px] text-end">{t('accounting.reconciliation.columns.business_received')}</Th>
                            <Th className="min-w-[150px] text-end">{t('accounting.reconciliation.columns.posted')}</Th>
                            <Th className="min-w-[150px] text-end">{t('accounting.reconciliation.columns.business_ledger')}</Th>
                        </tr>
                    </thead>
                    <tbody>
                        {report.totals.length === 0 ? (
                            <tr>
                                <td colSpan={5} className="text-center text-sm text-muted-foreground">
                                    {t('accounting.reconciliation.no_journals')}
                                </td>
                            </tr>
                        ) : (
                            report.totals.map((totals) => (
                                <tr key={totals.currency}>
                                    <td>
                                        <span className="text-sm font-medium text-mono">{totals.currency}</span>
                                    </td>
                                    <td className="whitespace-nowrap text-end text-sm">
                                        {totals.total} <span className="text-muted-foreground">({totals.journals})</span>
                                    </td>
                                    <td className="whitespace-nowrap text-end text-sm">
                                        {totals.businessTotal} <span className="text-muted-foreground">({totals.businessJournals})</span>
                                    </td>
                                    <td className="whitespace-nowrap text-end text-sm">{totals.postedTotal}</td>
                                    <td className={`whitespace-nowrap text-end text-sm font-medium ${totals.ledgerAgrees ? 'text-success' : 'text-destructive'}`}>
                                        {totals.businessLedgerTotal}
                                    </td>
                                </tr>
                            ))
                        )}
                    </tbody>
                </ReportTable>
                <div className="sgh-card-footer flex flex-wrap gap-x-6 gap-y-1 text-xs text-muted-foreground">
                    <span>{tChoice('accounting.reconciliation.corrected', report.correctedCount, { count: report.correctedCount })}</span>
                    <span>{tChoice('accounting.reconciliation.unsent', report.unsentCount, { count: report.unsentCount })}</span>
                </div>
            </div>

            {report.accounts.length > 0 && (
                <div className="sgh-card sgh-card-grid mb-5">
                    <div className="sgh-card-header">
                        <h3 className="sgh-card-title">{t('accounting.reconciliation.accounts_card')}</h3>
                    </div>
                    <ReportTable>
                        <thead>
                            <tr>
                                <Th className="min-w-[240px]">{t('accounting.reconciliation.columns.account')}</Th>
                                <Th className="min-w-[90px]">{t('accounting.reconciliation.columns.currency')}</Th>
                                <Th className="min-w-[140px] text-end">{t('accounting.reconciliation.columns.debits_flow_ledger')}</Th>
                                <Th className="min-w-[140px] text-end">{t('accounting.reconciliation.columns.debits_business')}</Th>
                                <Th className="min-w-[140px] text-end">{t('accounting.reconciliation.columns.credits_flow_ledger')}</Th>
                                <Th className="min-w-[140px] text-end">{t('accounting.reconciliation.columns.credits_business')}</Th>
                            </tr>
                        </thead>
                        <tbody>
                            {report.accounts.map((account) => {
                                const agreement = account.agrees ? 'text-success' : 'text-destructive';

                                return (
                                    <tr key={`${account.account}-${account.currency}`}>
                                        <td>
                                            <span className="text-sm font-medium text-mono">{account.account}</span>
                                        </td>
                                        <td>
                                            <span className="text-sm">{account.currency}</span>
                                        </td>
                                        <td className="whitespace-nowrap text-end text-sm">{account.debitTotal}</td>
                                        <td className={`whitespace-nowrap text-end text-sm font-medium ${agreement}`}>{account.businessDebitTotal}</td>
                                        <td className="whitespace-nowrap text-end text-sm">{account.creditTotal}</td>
                                        <td className={`whitespace-nowrap text-end text-sm font-medium ${agreement}`}>{account.businessCreditTotal}</td>
                                    </tr>
                                );
                            })}
                        </tbody>
                    </ReportTable>
                    <div className="sgh-card-footer text-xs text-muted-foreground">{t('accounting.reconciliation.accounts_hint')}</div>
                </div>
            )}

            {report.differences.length > 0 && (
                <div className="sgh-card sgh-card-grid">
                    <div className="sgh-card-header">
                        <h3 className="sgh-card-title">{t('accounting.reconciliation.differences_card')}</h3>
                        <span className="sgh-badge sgh-badge-sm sgh-badge-outline">{report.differenceCount}</span>
                    </div>
                    <ReportTable>
                        <thead>
                            <tr>
                                <Th className="min-w-[190px]">{t('accounting.reconciliation.columns.difference')}</Th>
                                <Th className="min-w-[110px]">{t('accounting.postings.columns.date')}</Th>
                                <Th className="min-w-[200px]">{t('accounting.reconciliation.columns.item')}</Th>
                                <Th className="min-w-[130px] text-end">{t('accounting.reconciliation.columns.flow_ledger_amount')}</Th>
                                <Th className="min-w-[130px] text-end">{t('accounting.reconciliation.columns.business_amount')}</Th>
                                <Th className="min-w-[260px]">{t('accounting.reconciliation.columns.next_step')}</Th>
                            </tr>
                        </thead>
                        <tbody>
                            {report.differences.map((difference, position) => (
                                <DifferenceRow key={position} difference={difference} />
                            ))}
                        </tbody>
                    </ReportTable>
                    {report.differenceCount > report.differences.length && (
                        <div className="sgh-card-footer text-xs text-muted-foreground">
                            {t('accounting.reconciliation.more_differences', { shown: report.differences.length, count: report.differenceCount })}
                        </div>
                    )}
                </div>
            )}
        </>
    );
}

function DifferenceRow({ difference }: { difference: ReconciliationDifferenceData }) {
    const { t } = useTranslation();
    const { date } = useFormatters();

    let item: ReactNode;
    if (difference.entryDescription !== null && difference.entryBranchId !== null) {
        item = (
            <>
                <Link href={cashbook(difference.entryBranchId)} className="sgh-link text-sm">
                    {difference.entryDescription}
                </Link>
                {difference.entryReference !== null && <span className="block text-xs text-muted-foreground">{difference.entryReference}</span>}
            </>
        );
    } else if (difference.account !== null) {
        item = <span className="text-sm font-medium text-mono">{difference.account}</span>;
    } else if (difference.hasPosting) {
        item = (
            <Link href={postings({ query: { q: difference.externalId } })} className="sgh-link text-sm">
                {t('accounting.reconciliation.view_journal')}
            </Link>
        );
    } else if (difference.externalId !== null) {
        item = <span className="text-xs break-all text-mono">{difference.externalId}</span>;
    } else {
        item = <span className="text-sm">{t('accounting.reconciliation.all_journals')}</span>;
    }

    return (
        <tr>
            <td>
                <span className="sgh-badge sgh-badge-sm sgh-badge-warning">{t(`accounting.reconciliation.types.${difference.type}`)}</span>
            </td>
            <td className="whitespace-nowrap">
                <span className="text-sm">{difference.date !== null ? date(difference.date) : '—'}</span>
            </td>
            <td>{item}</td>
            <td className="whitespace-nowrap text-end text-sm">{difference.flowLedgerAmount}</td>
            <td className="whitespace-nowrap text-end text-sm">{difference.businessAmount}</td>
            <td>
                <span className="text-sm text-secondary-foreground">{t(`accounting.reconciliation.next_steps.${difference.type}`)}</span>
            </td>
        </tr>
    );
}

/** A report table: the Blade page's tables have no border under the scrolling frame, unlike the shared DataTable. */
function ReportTable({ children }: { children: ReactNode }) {
    return (
        <div className="sgh-card-table">
            <div className="sgh-scrollable-x-auto">
                <table className="sgh-table sgh-table-border">{children}</table>
            </div>
        </div>
    );
}

import { Link } from '@inertiajs/react';
import { IconCalculatorFilled } from '@tabler/icons-react';
import { ExportButtons } from '@/components/reports/ExportButtons';
import { DateRangeFilters, ReportFilters } from '@/components/reports/ReportFilters';
import { ReportBody, ReportHeader } from '@/components/reports/ReportHeader';
import { useTranslation } from '@/lib/i18n';
import { cashPosition } from '@/routes/reports';
import { cashPosition as exportRoute } from '@/routes/reports/export';
import type { CashPositionProps } from '@/generated/data';

export default function CashPosition({ dateFrom, dateTo, cashbooks }: CashPositionProps) {
    const { t, tChoice } = useTranslation();

    return (
        <>
            <ReportHeader title={t('reports.cash_position.title')} description={t('reports.cash_position.description')} actions={<ExportButtons route={exportRoute} />} />
            <ReportBody>
                <ReportFilters action={cashPosition.url()}>
                    <DateRangeFilters dateFrom={dateFrom} dateTo={dateTo} fromLabel={t('reports.filters.period_from')} toLabel={t('reports.filters.period_to')} />
                </ReportFilters>

                {cashbooks.length === 0 ? (
                    <div className="sgh-card sgh-card-content flex flex-col items-center justify-center py-12">
                        <IconCalculatorFilled className="text-5xl text-muted-foreground mb-3" aria-hidden />
                        <p className="text-sm text-secondary-foreground">{t('reports.cash_position.empty')}</p>
                    </div>
                ) : (
                    <div className="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                        {cashbooks.map((book) => (
                            <div key={book.id} className="sgh-card p-5 flex flex-col gap-4">
                                <div className="flex items-center justify-between">
                                    <div>
                                        <div className="text-sm font-semibold text-mono">{book.branchName ?? t('reports.cash_position.unknown_branch')}</div>
                                        <div className="text-xs text-secondary-foreground">{t('reports.cash_position.cashbook', { currency: book.currencyCode })}</div>
                                    </div>
                                    <IconCalculatorFilled className="text-2xl text-muted-foreground" aria-hidden />
                                </div>

                                <div className="flex flex-col gap-1">
                                    <div className="text-xs text-secondary-foreground">{t('reports.cash_position.current_balance')}</div>
                                    <div className="text-2xl font-bold text-mono">
                                        {book.currencySymbol} {book.currentBalance}
                                    </div>
                                </div>

                                <div className="grid grid-cols-2 gap-3 rounded-lg bg-muted/40 p-3">
                                    <div>
                                        <div className="text-xs text-secondary-foreground mb-0.5">{t('reports.cash_position.approved_awaiting_release')}</div>
                                        <div className="text-sm font-semibold text-warning">{book.approvedAwaitingRelease}</div>
                                    </div>
                                    <div>
                                        <div className="text-xs text-secondary-foreground mb-0.5">{t('reports.cash_position.available_uncommitted_cash')}</div>
                                        <div className={`text-sm font-semibold ${book.isOverCommitted ? 'text-danger' : 'text-success'}`}>
                                            {book.currencySymbol} {book.availableUncommittedCash}
                                        </div>
                                    </div>
                                </div>

                                <div className="border-t border-border pt-3 grid grid-cols-2 gap-3">
                                    <div>
                                        <div className="text-xs text-secondary-foreground mb-0.5">{t('reports.cash_position.period_receipts')}</div>
                                        <div className="text-sm font-semibold text-success">+ {book.periodReceipts}</div>
                                    </div>
                                    <div>
                                        <div className="text-xs text-secondary-foreground mb-0.5">{t('reports.cash_position.period_payments')}</div>
                                        <div className="text-sm font-semibold text-danger">− {book.periodPayments}</div>
                                    </div>
                                </div>

                                {book.entriesUrl && (
                                    <Link href={book.entriesUrl} className="text-xs text-primary hover:underline">
                                        {tChoice('reports.cash_position.entries_in_period', book.entryCount)}
                                    </Link>
                                )}
                            </div>
                        ))}
                    </div>
                )}
            </ReportBody>
        </>
    );
}

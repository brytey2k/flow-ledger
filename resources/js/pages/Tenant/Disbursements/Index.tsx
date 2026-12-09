import { Head, Link } from '@inertiajs/react';
import { IconCalculatorFilled, IconCurrencyDollar } from '@tabler/icons-react';
import { Badge, type BadgeTone } from '@/components/ui/Badge';
import { Card } from '@/components/ui/Card';
import { EmptyState } from '@/components/ui/EmptyState';
import { IndexFilters } from '@/components/ui/IndexFilters';
import { PageBody, PageHeader } from '@/components/ui/PageHeader';
import { Pagination } from '@/components/ui/Pagination';
import { DataTable, Th } from '@/components/ui/Table';
import { cn } from '@/lib/cn';
import { useFormatters } from '@/lib/format';
import { useTranslation } from '@/lib/i18n';
import { index } from '@/routes/disbursements';
import { show } from '@/routes/payment-requests';
import type { DisbursementsIndexProps } from '@/generated/data';

/** The colour of each request type's pill; any other type is an uncoloured one. */
const TYPE_TONES: Record<string, BadgeTone> = { advance: 'primary', expense: 'warning' };

export default function Index({ requests, pagination, cashPositions, branches, filters }: DisbursementsIndexProps) {
    const { t, tChoice } = useTranslation();
    const { date } = useFormatters();

    const typeLabel = (type: string): string => (type in TYPE_TONES ? t(`payment_requests.types.${type}`) : type.charAt(0).toUpperCase() + type.slice(1));

    return (
        <>
            <Head title={t('disbursements.title')} />
            <PageHeader title={t('disbursements.title')} subtitle={t('disbursements.subtitle')} />
            <PageBody
                top={
                    <IndexFilters action={index.url()} query={filters.query} searchPlaceholder={t('disbursements.search_placeholder')}>
                        <div className="flex flex-col gap-1">
                            <label htmlFor="branch_id" className="sgh-form-label">
                                {t('common.columns.branch')}
                            </label>
                            <select id="branch_id" name="branch_id" className="sgh-select w-full" defaultValue={filters.branchId?.toString() ?? ''}>
                                <option value="">{t('common.all')}</option>
                                {branches.map((branch) => (
                                    <option key={branch.value} value={branch.value}>
                                        {branch.label}
                                    </option>
                                ))}
                            </select>
                        </div>
                    </IndexFilters>
                }
            >
                {cashPositions.length > 0 && (
                    <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                        {cashPositions.map((position, positionIndex) => (
                            <div key={positionIndex} className="sgh-card p-5">
                                <div className="flex items-start justify-between gap-3">
                                    <div>
                                        <div className="text-sm font-semibold text-mono">{position.branchName ?? t('disbursements.cash_position.unknown_branch')}</div>
                                        <div className="text-xs text-secondary-foreground">{t('disbursements.cash_position.available')}</div>
                                    </div>
                                    <IconCalculatorFilled className="text-2xl text-muted-foreground" aria-hidden />
                                </div>
                                <div className={cn('mt-4 text-2xl font-bold', position.isOvercommitted ? 'text-danger' : 'text-mono')}>
                                    {position.currencySymbol} {position.availableCash}
                                </div>
                                <div className="mt-3 grid grid-cols-2 gap-3 border-t border-border pt-3 text-xs">
                                    <div>
                                        <div className="text-secondary-foreground">{t('disbursements.cash_position.balance')}</div>
                                        <div className="mt-0.5 font-semibold text-mono">{position.currentBalance}</div>
                                    </div>
                                    <div>
                                        <div className="text-secondary-foreground">{t('disbursements.cash_position.commitments')}</div>
                                        <div className="mt-0.5 font-semibold text-warning">{position.approvedAwaitingRelease}</div>
                                    </div>
                                </div>
                            </div>
                        ))}
                    </div>
                )}

                <Card
                    title={t('disbursements.pending_card')}
                    flush
                    actions={
                        <Badge size="sm" outline>
                            {tChoice('disbursements.count', pagination.total)}
                        </Badge>
                    }
                >
                    {requests.length === 0 ? (
                        <EmptyState icon={IconCurrencyDollar} title={t('disbursements.empty.heading')} subtitle={t('disbursements.empty.subtext')} />
                    ) : (
                        <>
                            <DataTable>
                                <thead>
                                    <tr>
                                        <Th className="min-w-[60px]">#</Th>
                                        <Th className="min-w-[160px]">{t('common.columns.staff')}</Th>
                                        <Th className="min-w-[130px]">{t('common.columns.branch')}</Th>
                                        <Th className="min-w-[80px]">{t('common.columns.type')}</Th>
                                        <Th className="min-w-[140px]">{t('common.columns.amount')}</Th>
                                        <Th className="min-w-[130px]">{t('disbursements.columns.approved')}</Th>
                                        <Th className="min-w-[90px] text-center">{t('common.columns.actions')}</Th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {requests.map((request) => (
                                        <tr key={request.id}>
                                            <td>
                                                <span className="text-sm text-secondary-foreground">#{request.id}</span>
                                            </td>
                                            <td>
                                                <span className="text-sm font-medium text-mono">{request.staffName ?? '—'}</span>
                                            </td>
                                            <td>
                                                <span className="text-sm text-foreground">{request.branchName ?? '—'}</span>
                                            </td>
                                            <td>
                                                <Badge size="sm" tone={TYPE_TONES[request.type]}>
                                                    {typeLabel(request.type)}
                                                </Badge>
                                            </td>
                                            <td>
                                                <span className="text-sm font-medium text-mono">
                                                    {request.currencySymbol} {request.totalAmount}
                                                </span>
                                            </td>
                                            <td>
                                                <span className="text-sm text-foreground">{request.approvedAt ? date(request.approvedAt) : '—'}</span>
                                            </td>
                                            <td className="text-center">
                                                <Link href={show(request.id)} className="sgh-btn sgh-btn-sm sgh-btn-primary">
                                                    <IconCurrencyDollar aria-hidden />
                                                    {t('disbursements.buttons.disburse')}
                                                </Link>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </DataTable>
                            {pagination.lastPage > 1 && (
                                <div className="sgh-card-footer px-5 py-4 lg:px-7.5">
                                    <Pagination pagination={pagination} />
                                </div>
                            )}
                        </>
                    )}
                </Card>
            </PageBody>
        </>
    );
}

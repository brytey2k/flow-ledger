import { Head, Link } from '@inertiajs/react';
import { IconEyeFilled, IconFileArrowLeft, IconPlusFilled, IconWallet } from '@tabler/icons-react';
import { STATUS_TONES, statusLabel, TYPE_TONES, typeLabel } from '@/components/payment-requests/labels';
import { Badge } from '@/components/ui/Badge';
import { Card } from '@/components/ui/Card';
import { EmptyState } from '@/components/ui/EmptyState';
import { IndexFilters } from '@/components/ui/IndexFilters';
import { PageBody, PageHeader } from '@/components/ui/PageHeader';
import { Pagination } from '@/components/ui/Pagination';
import { DataTable, Th } from '@/components/ui/Table';
import { useFormatters } from '@/lib/format';
import { useTranslation } from '@/lib/i18n';
import { create, index, show } from '@/routes/payment-requests';
import { create as createRetirement } from '@/routes/retirement-requests';
import type { PaymentRequestsIndexProps } from '@/generated/data';

/** The status filter's choices, by value; "all" sends no status. */
const STATUS_FILTERS = ['all', 'draft', 'in_workflow', 'approved', 'disbursed', 'pending_retirement', 'retired', 'sent_back', 'denied', 'cancelled'];

export default function Index({ requests, pagination, branches, filters, can }: PaymentRequestsIndexProps) {
    const { t, tChoice } = useTranslation();
    const { date } = useFormatters();

    const newRequestButton = can.create && (
        <Link className="sgh-btn sgh-btn-primary" href={create()}>
            <IconPlusFilled aria-hidden />
            {t('payment_requests.add_new')}
        </Link>
    );

    return (
        <>
            <Head title={t('payment_requests.title')} />
            <PageHeader title={t('payment_requests.title')} subtitle={t('payment_requests.subtitle')} actions={newRequestButton} />
            <PageBody>
                <IndexFilters action={index.url()} query={filters.query} searchPlaceholder={t('payment_requests.search_placeholder')}>
                    <div className="flex flex-col gap-1">
                        <label htmlFor="status" className="sgh-form-label">
                            {t('payment_requests.filters.status_label')}
                        </label>
                        <select id="status" name="status" className="sgh-select w-full" defaultValue={filters.status ?? ''}>
                            {STATUS_FILTERS.map((value) => (
                                <option key={value} value={value === 'all' ? '' : value}>
                                    {t(`payment_requests.filters.status_options.${value}`)}
                                </option>
                            ))}
                        </select>
                    </div>
                    <div className="flex flex-col gap-1">
                        <label htmlFor="scope" className="sgh-form-label">
                            {t('payment_requests.filters.scope_label')}
                        </label>
                        <select id="scope" name="scope" className="sgh-select w-full" defaultValue={filters.scope}>
                            <option value="branch">{t('payment_requests.filters.scope_options.branch')}</option>
                            <option value="mine">{t('payment_requests.filters.scope_options.mine')}</option>
                        </select>
                    </div>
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
                <Card
                    title={t('payment_requests.all')}
                    flush
                    actions={
                        <Badge size="sm" outline>
                            {tChoice('payment_requests.count', pagination.total)}
                        </Badge>
                    }
                >
                    {requests.length === 0 ? (
                        <EmptyState
                            icon={IconWallet}
                            title={t('payment_requests.empty.heading')}
                            subtitle={t('payment_requests.empty.subtext')}
                            action={newRequestButton}
                        />
                    ) : (
                        <>
                            <DataTable>
                                <thead>
                                    <tr>
                                        <Th className="min-w-[60px]">#</Th>
                                        <Th className="min-w-[160px]">{t('common.columns.staff')}</Th>
                                        <Th className="min-w-[130px]">{t('common.columns.branch')}</Th>
                                        <Th className="min-w-[80px]">{t('common.columns.type')}</Th>
                                        <Th className="min-w-[120px]">{t('common.columns.amount')}</Th>
                                        <Th className="min-w-[110px]">{t('common.columns.status')}</Th>
                                        <Th className="min-w-[110px]">{t('common.columns.date')}</Th>
                                        <Th className="min-w-[180px] text-center">{t('common.columns.actions')}</Th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {requests.map((request) => (
                                        <tr key={request.id}>
                                            <td>
                                                <span className="text-sm text-secondary-foreground">{`#${request.id}`}</span>
                                            </td>
                                            <td>
                                                <span className="text-sm font-medium text-mono">{request.staffName ?? '—'}</span>
                                            </td>
                                            <td>
                                                <span className="text-sm text-foreground">{request.branchName ?? '—'}</span>
                                            </td>
                                            <td>
                                                <Badge size="sm" tone={TYPE_TONES[request.type]}>
                                                    {typeLabel(t, request.type)}
                                                </Badge>
                                            </td>
                                            <td>
                                                <span className="text-sm font-medium text-mono">
                                                    {`${request.currencySymbol ?? ''} ${request.totalAmount}`}
                                                </span>
                                            </td>
                                            <td>
                                                <Badge size="sm" tone={STATUS_TONES[request.status]}>
                                                    {statusLabel(t, request.status)}
                                                </Badge>
                                            </td>
                                            <td>
                                                <span className="text-sm text-foreground">{request.createdAt ? date(request.createdAt) : ''}</span>
                                            </td>
                                            <td className="text-center">
                                                <div className="flex items-center justify-center gap-2">
                                                    <Link href={show(request.id)} className="sgh-btn sgh-btn-sm sgh-btn-outline">
                                                        <IconEyeFilled aria-hidden />
                                                        {t('common.view')}
                                                    </Link>
                                                    {request.canRetire && (
                                                        <Link href={createRetirement(request.id)} className="sgh-btn sgh-btn-sm sgh-btn-primary">
                                                            <IconFileArrowLeft aria-hidden />
                                                            {t('payment_requests.buttons.retire')}
                                                        </Link>
                                                    )}
                                                </div>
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

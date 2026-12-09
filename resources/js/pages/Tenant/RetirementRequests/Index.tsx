import { Head, Link } from '@inertiajs/react';
import { IconEyeFilled, IconFileArrowLeft } from '@tabler/icons-react';
import { RETIREMENT_STATUSES, STATUS_TONES, statusLabel } from '@/components/retirements/status';
import { Badge, type BadgeTone } from '@/components/ui/Badge';
import { Card } from '@/components/ui/Card';
import { IndexFilters } from '@/components/ui/IndexFilters';
import { PageBody, PageHeader } from '@/components/ui/PageHeader';
import { Pagination } from '@/components/ui/Pagination';
import { DataTable, Th } from '@/components/ui/Table';
import { useFormatters } from '@/lib/format';
import { useTranslation } from '@/lib/i18n';
import { show as showPaymentRequest } from '@/routes/payment-requests';
import { index, show } from '@/routes/retirement-requests';
import type { RetirementRequestsIndexProps } from '@/generated/data';

/** The pill under each difference: its label key and colour. */
const DIFFERENCE_TYPES: Record<string, { label: string; tone?: BadgeTone }> = {
    pay_to_staff: { label: 'retirements.status.pay_to_staff', tone: 'warning' },
    refund_to_company: { label: 'retirements.status.refund_company', tone: 'danger' },
    nil: { label: 'retirements.status.nil' },
};

export default function Index({ retirements, pagination, filters }: RetirementRequestsIndexProps) {
    const { t, tChoice } = useTranslation();
    const { date } = useFormatters();

    return (
        <>
            <Head title={t('retirements.title')} />
            <PageHeader title={t('retirements.title')} subtitle={t('retirements.subtitle')} />
            <PageBody
                top={
                    <IndexFilters action={index.url()} query={filters.query} searchPlaceholder={t('retirements.search_placeholder')}>
                        <div className="flex flex-col gap-1">
                            <label htmlFor="status" className="sgh-form-label">
                                {t('common.columns.status')}
                            </label>
                            <select id="status" name="status" className="sgh-select w-full" defaultValue={filters.status ?? ''}>
                                <option value="">{t('common.all_statuses')}</option>
                                {RETIREMENT_STATUSES.map((status) => (
                                    <option key={status} value={status}>
                                        {t(`retirements.statuses.${status}`)}
                                    </option>
                                ))}
                            </select>
                        </div>
                    </IndexFilters>
                }
            >
                <Card
                    title={t('retirements.all')}
                    flush
                    actions={
                        <Badge size="sm" outline>
                            {tChoice('retirements.count', pagination.total)}
                        </Badge>
                    }
                >
                    {retirements.length === 0 ? (
                        <div className="sgh-card-content flex flex-col gap-4 p-5 lg:p-7.5 lg:pt-4">
                            <div className="flex flex-col items-center justify-center py-12">
                                <IconFileArrowLeft className="mb-4 text-6xl text-muted-foreground" aria-hidden />
                                <h3 className="mb-2 text-lg font-medium text-foreground">{t('retirements.empty.heading')}</h3>
                                <p className="text-sm text-secondary-foreground">{t('retirements.empty.subtext')}</p>
                            </div>
                        </div>
                    ) : (
                        <>
                            <DataTable>
                                <thead>
                                    <tr>
                                        <Th className="min-w-[60px]">#</Th>
                                        <Th className="min-w-[60px]">{t('retirements.columns.advance')}</Th>
                                        <Th className="min-w-[160px]">{t('common.columns.staff')}</Th>
                                        <Th className="min-w-[130px]">{t('retirements.columns.amount_expended')}</Th>
                                        <Th className="min-w-[130px]">{t('retirements.columns.difference')}</Th>
                                        <Th className="min-w-[110px]">{t('common.columns.status')}</Th>
                                        <Th className="min-w-[110px]">{t('common.columns.date')}</Th>
                                        <Th className="min-w-[90px] text-center">{t('common.columns.actions')}</Th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {retirements.map((retirement) => {
                                        const difference = retirement.differenceType ? DIFFERENCE_TYPES[retirement.differenceType] : undefined;

                                        return (
                                            <tr key={retirement.id}>
                                                <td>
                                                    <span className="text-sm text-secondary-foreground">#{retirement.id}</span>
                                                </td>
                                                <td>
                                                    <Link href={showPaymentRequest(retirement.paymentRequestId)} className="text-sm text-primary hover:underline">
                                                        #{retirement.paymentRequestId}
                                                    </Link>
                                                </td>
                                                <td>
                                                    <span className="text-sm font-medium text-mono">{retirement.staffName ?? '—'}</span>
                                                </td>
                                                <td>
                                                    <span className="text-sm font-medium text-mono">
                                                        {retirement.currencySymbol} {retirement.totalAmountExpended}
                                                    </span>
                                                </td>
                                                <td>
                                                    <div className="flex flex-col gap-0.5">
                                                        <span className="text-sm font-medium text-mono">
                                                            {retirement.currencySymbol} {retirement.differenceAmount}
                                                        </span>
                                                        <Badge size="sm" tone={difference?.tone}>
                                                            {difference ? t(difference.label) : '—'}
                                                        </Badge>
                                                    </div>
                                                </td>
                                                <td>
                                                    <Badge size="sm" tone={STATUS_TONES[retirement.status]}>
                                                        {statusLabel(t, retirement.status)}
                                                    </Badge>
                                                </td>
                                                <td>
                                                    <span className="text-sm text-foreground">{retirement.createdAt ? date(retirement.createdAt) : null}</span>
                                                </td>
                                                <td className="text-center">
                                                    <Link href={show(retirement.id)} className="sgh-btn sgh-btn-sm sgh-btn-outline">
                                                        <IconEyeFilled aria-hidden />
                                                        {t('common.view')}
                                                    </Link>
                                                </td>
                                            </tr>
                                        );
                                    })}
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

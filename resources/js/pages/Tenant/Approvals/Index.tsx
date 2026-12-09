import { Form, Head, Link } from '@inertiajs/react';
import { IconEyeFilled, IconShieldCheckFilled } from '@tabler/icons-react';
import { typeLabel } from '@/components/workflows/templateType';
import { Badge, type BadgeTone } from '@/components/ui/Badge';
import { Card } from '@/components/ui/Card';
import { PageBody, PageHeader } from '@/components/ui/PageHeader';
import { Pagination } from '@/components/ui/Pagination';
import { DataTable, Th } from '@/components/ui/Table';
import { useFormatters } from '@/lib/format';
import { useTranslation } from '@/lib/i18n';
import { show } from '@/routes/approvals';
import { respond } from '@/routes/document-review-referrals';
import type { ApprovalsIndexProps } from '@/generated/data';

/** The colour of each request type's pill in the inbox; any other type is an uncoloured one. */
const TYPE_TONES: Record<string, BadgeTone> = {
    advance: 'primary',
    expense: 'warning',
    retirement: 'success',
};

export default function Index({ referrals, items, pagination }: ApprovalsIndexProps) {
    const { t, tChoice } = useTranslation();
    const { date } = useFormatters();

    return (
        <>
            <Head title={t('approvals.title')} />
            <PageHeader title={t('approvals.title')} subtitle={t('approvals.subtitle')} />
            <PageBody>
                {referrals.length > 0 && (
                    <Card
                        title={t('approvals.referrals.title')}
                        actions={
                            <Badge size="sm" tone="warning">
                                {referrals.length}
                            </Badge>
                        }
                        contentClassName="flex flex-col gap-4 p-5"
                    >
                        {referrals.map((referral) => (
                            <div key={referral.id} className="rounded-lg border border-border p-4">
                                <div className="mb-3 flex flex-wrap items-start justify-between gap-2">
                                    <div>
                                        <p className="text-sm font-medium text-mono">
                                            {t('approvals.request_number', {
                                                id: referral.requestId,
                                            })}
                                        </p>
                                        <p className="text-xs text-secondary-foreground">
                                            {t('approvals.referrals.prior_stage', {
                                                stage: referral.priorStageName ?? '—',
                                            })}
                                        </p>
                                    </div>
                                    <Link href={referral.requestUrl} className="sgh-btn sgh-btn-sm sgh-btn-outline">
                                        {t('approvals.referrals.view_documents')}
                                    </Link>
                                </div>
                                <Form action={respond(referral.id)} className="grid gap-3 sm:grid-cols-[160px_1fr_auto]" disableWhileProcessing>
                                    {({ errors, processing }) => (
                                        <>
                                            <select
                                                name="decision"
                                                className="sgh-select w-full"
                                                required
                                                aria-label={t('approvals.referrals.decision')}
                                                defaultValue="confirmed"
                                            >
                                                <option value="confirmed">{t('approvals.decisions.confirmed')}</option>
                                                <option value="concern">{t('approvals.decisions.concern')}</option>
                                            </select>
                                            <input
                                                name="comment"
                                                className="sgh-input w-full"
                                                placeholder={t('approvals.referrals.comment_placeholder')}
                                                aria-label={t('approvals.referrals.comment')}
                                                aria-invalid={errors.comment ? true : undefined}
                                            />
                                            <button type="submit" className="sgh-btn sgh-btn-primary" disabled={processing}>
                                                {t('approvals.referrals.submit')}
                                            </button>
                                            {(errors.comment || errors.decision) && (
                                                <p className="text-sm text-destructive sm:col-span-3">{errors.comment ?? errors.decision}</p>
                                            )}
                                        </>
                                    )}
                                </Form>
                            </div>
                        ))}
                    </Card>
                )}

                <Card
                    title={t('approvals.pending_reviews')}
                    flush
                    actions={
                        <Badge size="sm" outline>
                            {tChoice('approvals.count', pagination.total)}
                        </Badge>
                    }
                >
                    {items.length === 0 ? (
                        <div className="sgh-card-content flex flex-col gap-4 p-5 lg:p-7.5 lg:pt-4">
                            <div className="flex flex-col items-center justify-center py-12">
                                <IconShieldCheckFilled className="mb-4 text-6xl text-muted-foreground" aria-hidden />
                                <h3 className="mb-2 text-lg font-medium text-foreground">{t('approvals.empty.heading')}</h3>
                                <p className="text-sm text-secondary-foreground">{t('approvals.empty.subtext')}</p>
                            </div>
                        </div>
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
                                        <Th className="min-w-[130px]">{t('common.columns.stage')}</Th>
                                        <Th className="min-w-[110px]">{t('common.columns.submitted')}</Th>
                                        <Th className="min-w-[90px] text-center">{t('common.columns.actions')}</Th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {items.map((item) => (
                                        <tr key={item.instanceStageId}>
                                            <td>
                                                <span className="text-sm text-secondary-foreground">#{item.requestId}</span>
                                            </td>
                                            <td>
                                                <span className="text-sm font-medium text-mono">{item.staffName ?? '—'}</span>
                                            </td>
                                            <td>
                                                <span className="text-sm text-foreground">{item.branchName ?? '—'}</span>
                                            </td>
                                            <td>
                                                <Badge size="sm" tone={TYPE_TONES[item.type]}>
                                                    {typeLabel(item.type, t)}
                                                </Badge>
                                            </td>
                                            <td>
                                                <span className="text-sm font-medium text-mono">
                                                    {item.currencySymbol} {item.totalAmount}
                                                </span>
                                            </td>
                                            <td>
                                                <span className="text-sm text-foreground">{item.stageName}</span>
                                            </td>
                                            <td>
                                                <span className="text-sm text-foreground">{item.submittedAt ? date(item.submittedAt) : '—'}</span>
                                            </td>
                                            <td className="text-center">
                                                <Link href={show(item.instanceStageId)} className="sgh-btn sgh-btn-sm sgh-btn-primary">
                                                    <IconEyeFilled aria-hidden />
                                                    {t('common.review')}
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

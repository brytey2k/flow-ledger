import { Form, Head, Link } from '@inertiajs/react';
import {
    type Icon,
    IconAlertTriangle,
    IconBook,
    IconBuildingBank,
    IconClockExclamation,
    IconInfoSquareRoundedFilled,
    IconLink,
    IconScale,
    IconSend,
    IconSettingsFilled,
} from '@tabler/icons-react';
import { IndexFilters } from '@/components/ui/IndexFilters';
import { NativeSelect } from '@/components/ui/Input';
import { PageHeader } from '@/components/ui/PageHeader';
import { Pagination } from '@/components/ui/Pagination';
import { DataTable, Th } from '@/components/ui/Table';
import { useFormatters } from '@/lib/format';
import { useTranslation } from '@/lib/i18n';
import { edit as settings } from '@/routes/accounting-integration';
import { index, reconciliation, retry } from '@/routes/ledger-postings';
import type { LedgerPostingsIndexProps, LedgerPostingStatus } from '@/generated/data';

const STATUS_BADGES: Record<LedgerPostingStatus, string> = {
    awaiting_mapping: 'sgh-badge-warning',
    pending: 'sgh-badge-outline',
    unprepared: 'sgh-badge-danger',
    received: 'sgh-badge-primary',
    posted: 'sgh-badge-success',
    blocked: 'sgh-badge-warning',
    failed: 'sgh-badge-danger',
    rejected: 'sgh-badge-danger',
    reversed: 'sgh-badge-info',
    conflict: 'sgh-badge-danger',
    invalid: 'sgh-badge-danger',
};

const TILE_ICONS: Record<string, Icon> = {
    awaiting_mapping: IconLink,
    stale: IconClockExclamation,
    attention: IconBuildingBank,
    review: IconAlertTriangle,
};

export default function Postings({ postings, pagination, summary, statuses, query, status, isActive, reconciliationAlert, canManage }: LedgerPostingsIndexProps) {
    const { t } = useTranslation();
    const { date } = useFormatters();

    return (
        <>
            <Head title={t('accounting.postings.title')} />
            <PageHeader
                title={t('accounting.postings.title')}
                subtitle={t('accounting.postings.subtitle')}
                actions={
                    <>
                        <Link href={reconciliation()} className="sgh-btn sgh-btn-outline">
                            <IconScale aria-hidden />
                            {t('accounting.reconciliation.title')}
                        </Link>
                        {canManage && (
                            <Link href={settings()} className="sgh-btn sgh-btn-outline">
                                <IconSettingsFilled aria-hidden />
                                {t('accounting.settings.title')}
                            </Link>
                        )}
                    </>
                }
            />

            <div className="sgh-container-fixed">
                {!isActive && (
                    <div className="sgh-alert sgh-alert-light sgh-alert-warning mb-5">
                        <span className="sgh-alert-icon">
                            <IconInfoSquareRoundedFilled className="text-xl" aria-hidden />
                        </span>
                        <div className="sgh-alert-content">
                            <div className="sgh-alert-description">{t('accounting.postings.not_active')}</div>
                        </div>
                    </div>
                )}

                {reconciliationAlert !== null && (
                    <div className="sgh-alert sgh-alert-light sgh-alert-warning mb-5">
                        <span className="sgh-alert-icon">
                            <IconScale className="text-xl" aria-hidden />
                        </span>
                        <div className="sgh-alert-content">
                            <div className="sgh-alert-description">
                                {t('accounting.reconciliation.banner', { month: reconciliationAlert.label })}{' '}
                                <Link href={reconciliation({ query: { month: reconciliationAlert.month } })} className="sgh-link">
                                    {t('accounting.reconciliation.banner_action')}
                                </Link>
                            </div>
                        </div>
                    </div>
                )}

                <div className="mb-5 grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
                    {summary.map((tile) => {
                        const TileIcon = TILE_ICONS[tile.key] ?? IconAlertTriangle;

                        return (
                            <Link key={tile.key} href={index({ query: { status: tile.status } })} className="sgh-card">
                                <div className="sgh-card-content flex flex-col gap-2 p-5">
                                    <div className="flex items-center justify-between">
                                        <span className="text-sm font-medium text-muted-foreground">{t(`accounting.postings.summary.${tile.key}`)}</span>
                                        <TileIcon className={`text-lg ${tile.value > 0 ? 'text-warning' : 'text-muted-foreground'}`} aria-hidden />
                                    </div>
                                    <span className="text-3xl font-semibold text-mono">{tile.value}</span>
                                    <span className="text-xs text-muted-foreground">{t(`accounting.postings.summary.${tile.key}_hint`)}</span>
                                </div>
                            </Link>
                        );
                    })}
                </div>

                <IndexFilters action={index.url()} query={query}>
                    <div className="flex flex-col gap-1">
                        <label htmlFor="status" className="sgh-form-label">
                            {t('accounting.postings.columns.status')}
                        </label>
                        <NativeSelect id="status" name="status" defaultValue={status ?? ''} options={[{ value: '', label: t('common.all') }, ...statuses]} />
                    </div>
                </IndexFilters>

                <div className="sgh-card sgh-card-grid">
                    <div className="sgh-card-header">
                        <h3 className="sgh-card-title">{t('accounting.postings.card')}</h3>
                        <span className="sgh-badge sgh-badge-sm sgh-badge-outline">{pagination.total}</span>
                    </div>

                    {postings.length === 0 ? (
                        <div className="sgh-card-content flex flex-col items-center justify-center py-12">
                            <IconBook className="mb-4 text-6xl text-muted-foreground" aria-hidden />
                            <h3 className="mb-2 text-lg font-medium text-foreground">{t('accounting.postings.empty.heading')}</h3>
                            <p className="text-sm text-secondary-foreground">{t('accounting.postings.empty.subtext')}</p>
                        </div>
                    ) : (
                        <>
                            <DataTable>
                                <thead>
                                    <tr>
                                        <Th className="min-w-[110px]">{t('accounting.postings.columns.date')}</Th>
                                        <Th className="min-w-[220px]">{t('accounting.postings.columns.journal')}</Th>
                                        <Th className="min-w-[130px]">{t('accounting.postings.columns.amount')}</Th>
                                        <Th className="min-w-[150px]">{t('accounting.postings.columns.status')}</Th>
                                        <Th className="min-w-[120px]">{t('accounting.postings.columns.business_journal')}</Th>
                                        <Th className="min-w-[220px]">{t('accounting.postings.columns.problem')}</Th>
                                        <Th className="min-w-[110px] text-center">{t('common.columns.actions')}</Th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {postings.map((posting) => (
                                        <tr key={posting.id}>
                                            <td className="whitespace-nowrap">
                                                <span className="text-sm text-foreground">{posting.date ? date(posting.date) : ''}</span>
                                            </td>
                                            <td>
                                                <div className="flex flex-col gap-0.5">
                                                    <span className="text-sm font-medium text-mono">{posting.description}</span>
                                                    {posting.isReversal ? (
                                                        <span className="text-xs text-muted-foreground">{t('accounting.postings.reversal_of')}</span>
                                                    ) : (
                                                        posting.reference !== null && <span className="text-xs text-muted-foreground">{posting.reference}</span>
                                                    )}
                                                </div>
                                            </td>
                                            <td className="whitespace-nowrap">
                                                <span className="text-sm font-medium text-mono">{posting.amount ?? '—'}</span>
                                            </td>
                                            <td>
                                                <span className={`sgh-badge sgh-badge-sm ${STATUS_BADGES[posting.status]}`}>{t(`accounting.postings.statuses.${posting.status}`)}</span>
                                            </td>
                                            <td>
                                                <span className="text-sm text-foreground">{posting.journalNumber ?? '—'}</span>
                                            </td>
                                            <td>
                                                {posting.lastError !== null ? (
                                                    <span className="text-sm text-secondary-foreground">{posting.lastError}</span>
                                                ) : (
                                                    <span className="text-sm text-muted-foreground">—</span>
                                                )}
                                            </td>
                                            <td className="text-center">
                                                {posting.canRetry && (
                                                    <Form action={retry(posting.id)} options={{ preserveScroll: true }}>
                                                        {({ processing }) => (
                                                            <button type="submit" className="sgh-btn sgh-btn-sm sgh-btn-outline" disabled={processing}>
                                                                <IconSend aria-hidden />
                                                                {t('accounting.postings.retry')}
                                                            </button>
                                                        )}
                                                    </Form>
                                                )}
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
                </div>
            </div>
        </>
    );
}

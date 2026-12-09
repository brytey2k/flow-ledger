import { Head } from '@inertiajs/react';
import { TenantAdminNav } from '@/components/landlord/TenantAdminNav';
import { useFormatters } from '@/lib/format';
import { useTranslation } from '@/lib/i18n';
import type { CountData, TenantHealthProps } from '@/generated/data';

export default function Health(props: TenantHealthProps) {
    const { tenant } = props;
    const { t } = useTranslation();
    const { number } = useFormatters();
    const ago = (value: string | null) => value ?? t('landlord.never');

    const tiles: { label: string; value: string | number; hint: string | null }[] = [
        { label: t('landlord.health.blocked_stages'), value: props.blockedStages, hint: t('landlord.health.blocked_stages_hint') },
        { label: t('landlord.health.stale_stages'), value: props.staleStages, hint: t('landlord.health.stale_stages_hint', { days: props.staleDays }) },
        { label: t('landlord.health.overdue_retirements'), value: props.overdueRetirements, hint: t('landlord.health.overdue_retirements_hint') },
        { label: t('landlord.health.failed_jobs'), value: props.failedJobs, hint: null },
        { label: t('landlord.health.attachments'), value: number(props.attachments), hint: props.storageSize },
        { label: t('landlord.health.last_backup'), value: ago(props.lastBackupAgo), hint: t('landlord.health.last_backup_hint') },
        { label: t('landlord.health.last_restore_test'), value: ago(props.lastRestoreTestAgo), hint: t('landlord.health.last_restore_test_hint') },
        { label: t('landlord.health.last_activity'), value: ago(props.lastActivityAgo), hint: null },
    ];
    const groups: [string, CountData[]][] = [
        [t('landlord.health.payment_requests_by_status'), props.paymentRequests],
        [t('landlord.health.retirements_by_status'), props.retirements],
        [t('landlord.health.users'), props.users],
    ];

    return (
        <>
            <Head title={t('landlord.health.title')} />
            <TenantAdminNav tenantId={tenant.id} current="health" />
            <div className="sgh-container-fixed">
                <div className="flex flex-col gap-2 pb-7.5">
                    <h1 className="text-xl font-medium leading-none text-mono">{t('landlord.health.title')}</h1>
                    <p className="text-sm text-secondary-foreground">{t('landlord.health.subtitle')}</p>
                </div>
            </div>

            <div className="sgh-container-fixed">
                <div className="grid gap-5 lg:gap-7.5">
                    <div className="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                        {tiles.map((tile) => (
                            <div key={tile.label} className="sgh-card">
                                <div className="sgh-card-content flex flex-col gap-1">
                                    <span className="text-2sm text-secondary-foreground">{tile.label}</span>
                                    <span className="text-2xl font-semibold text-mono">{tile.value}</span>
                                    {tile.hint && <span className="text-2sm text-muted-foreground">{tile.hint}</span>}
                                </div>
                            </div>
                        ))}
                    </div>

                    <div className="grid gap-5 lg:grid-cols-3">
                        {groups.map(([title, counts]) => (
                            <div key={title} className="sgh-card">
                                <div className="sgh-card-header">
                                    <h3 className="sgh-card-title">{title}</h3>
                                </div>
                                <div className="sgh-card-content grid gap-2 text-sm">
                                    {counts.length > 0 ? (
                                        counts.map((row) => (
                                            <div key={row.label} className="flex justify-between">
                                                <span>{row.label}</span>
                                                <span className="font-medium">{number(row.count)}</span>
                                            </div>
                                        ))
                                    ) : (
                                        <span className="text-muted-foreground">{t('landlord.health.none')}</span>
                                    )}
                                </div>
                            </div>
                        ))}
                    </div>
                </div>
            </div>
        </>
    );
}

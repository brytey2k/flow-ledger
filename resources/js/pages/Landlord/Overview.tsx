import { Form, Head, Link } from '@inertiajs/react';
import { useFormatters } from '@/lib/format';
import { useTranslation } from '@/lib/i18n';
import { refresh } from '@/routes/landlord/overview';
import { index as health } from '@/routes/landlord/tenants/health';
import type { PlatformOverviewProps } from '@/generated/data';

export default function Overview({ oldestReadingAgo, stalledProcesses, backupProblems, totals, tenants }: PlatformOverviewProps) {
    const { t } = useTranslation();
    const { number } = useFormatters();

    const tiles: [string, number][] = [
        [t('landlord.overview.tiles.tenants'), totals.tenants],
        [t('landlord.overview.tiles.needing_attention'), totals.needingAttention],
        [t('landlord.overview.tiles.failed_jobs'), totals.failedJobs],
        [t('landlord.overview.tiles.blocked_stages'), totals.blockedStages],
    ];
    const ago = (value: string | null) => value ?? t('landlord.never');

    return (
        <>
            <Head title={t('landlord.overview.title')} />
            <div className="sgh-container-fixed">
                <div className="flex flex-col gap-2 pb-7.5">
                    <h1 className="text-xl font-medium leading-none text-mono">{t('landlord.overview.title')}</h1>
                    <p className="text-sm text-secondary-foreground">
                        {oldestReadingAgo ? t('landlord.overview.subtitle_with_oldest', { ago: oldestReadingAgo }) : t('landlord.overview.subtitle')}
                    </p>
                    <Form action={refresh()} disableWhileProcessing>
                        <button type="submit" className="sgh-btn sgh-btn-sm sgh-btn-outline">
                            {t('landlord.overview.refresh')}
                        </button>
                    </Form>
                </div>
            </div>

            <div className="sgh-container-fixed">
                <div className="grid gap-5 lg:gap-7.5">
                    {stalledProcesses.length > 0 && (
                        <div className="sgh-card">
                            <div className="sgh-card-header">
                                <h3 className="sgh-card-title text-destructive">{t('landlord.overview.background_processing')}</h3>
                            </div>
                            <div className="sgh-card-content grid gap-1 text-sm">
                                {stalledProcesses.map(({ process, lastSeenAgo }) => {
                                    const label = t(`landlord.overview.${process}`);

                                    return (
                                        <span key={process}>
                                            {lastSeenAgo ? t('landlord.overview.last_seen', { label, ago: lastSeenAgo }) : t('landlord.overview.not_seen', { label })}
                                        </span>
                                    );
                                })}
                            </div>
                        </div>
                    )}

                    {backupProblems.length > 0 && (
                        <div className="sgh-card">
                            <div className="sgh-card-header">
                                <h3 className="sgh-card-title text-destructive">{t('landlord.overview.backup_problems')}</h3>
                            </div>
                            <div className="sgh-card-content grid gap-1 text-sm">
                                {backupProblems.map((problem) => (
                                    <span key={problem}>{problem}</span>
                                ))}
                            </div>
                        </div>
                    )}

                    <div className="grid gap-5 sm:grid-cols-2">
                        {tiles.map(([label, value]) => (
                            <div key={label} className="sgh-card">
                                <div className="sgh-card-content flex flex-col gap-1">
                                    <span className="text-2sm text-secondary-foreground">{label}</span>
                                    <span className="text-2xl font-semibold text-mono">{number(value)}</span>
                                </div>
                            </div>
                        ))}
                    </div>

                    <div className="sgh-card">
                        <div className="sgh-card-table">
                            <div className="sgh-scrollable-x-auto">
                                <table className="sgh-table sgh-table-border">
                                    <thead>
                                        <tr>
                                            <th>{t('landlord.overview.columns.customer')}</th>
                                            <th>{t('landlord.overview.columns.status')}</th>
                                            <th>{t('landlord.overview.columns.last_activity')}</th>
                                            <th>{t('landlord.overview.columns.last_backup')}</th>
                                            <th>{t('landlord.overview.columns.last_restore_test')}</th>
                                            <th>{t('landlord.overview.columns.needs_attention')}</th>
                                            <th></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {tenants.length === 0 ? (
                                            <tr>
                                                <td colSpan={7} className="text-center text-muted-foreground">
                                                    {t('landlord.overview.empty')}
                                                </td>
                                            </tr>
                                        ) : (
                                            tenants.map((tenant) => (
                                                <tr key={tenant.id}>
                                                    <td className="font-medium text-mono">
                                                        {tenant.name}
                                                        <div className="text-2sm font-normal text-muted-foreground">{tenant.id}</div>
                                                    </td>
                                                    <td>
                                                        <span className={`sgh-badge sgh-badge-sm ${tenant.suspended ? 'sgh-badge-warning' : 'sgh-badge-success'}`}>
                                                            {tenant.suspended ? t('landlord.status_suspended') : t('landlord.status_active')}
                                                        </span>
                                                    </td>
                                                    <td>{tenant.hasSnapshot ? ago(tenant.lastActivityAgo) : t('landlord.dash')}</td>
                                                    <td>{tenant.hasSnapshot ? ago(tenant.lastBackupAgo) : t('landlord.dash')}</td>
                                                    <td>{tenant.hasSnapshot ? ago(tenant.lastRestoreTestAgo) : t('landlord.dash')}</td>
                                                    <td>
                                                        {!tenant.read ? (
                                                            <span className="text-muted-foreground">{t('landlord.overview.not_read_yet')}</span>
                                                        ) : (
                                                            <>
                                                                {tenant.attention.length > 0 ? (
                                                                    tenant.attention.map((reason) => (
                                                                        <div key={reason} className="text-destructive">
                                                                            {reason}
                                                                        </div>
                                                                    ))
                                                                ) : (
                                                                    <span className="text-muted-foreground">{t('landlord.overview.all_clear')}</span>
                                                                )}
                                                                <div className="text-2sm text-muted-foreground">{t('landlord.overview.read_ago', { ago: tenant.readAgo ?? '' })}</div>
                                                            </>
                                                        )}
                                                    </td>
                                                    <td className="text-end">
                                                        <Link className="sgh-btn sgh-btn-sm sgh-btn-outline" href={health(tenant.id)}>
                                                            {t('landlord.overview.details')}
                                                        </Link>
                                                    </td>
                                                </tr>
                                            ))
                                        )}
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </>
    );
}

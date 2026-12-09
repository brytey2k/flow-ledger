import { Form, Head } from '@inertiajs/react';
import { TenantAdminNav } from '@/components/landlord/TenantAdminNav';
import { useTranslation } from '@/lib/i18n';
import { discard, retry } from '@/routes/landlord/tenants/failed-jobs';
import type { TenantFailedJobsProps } from '@/generated/data';

export default function FailedJobs({ tenant, jobs }: TenantFailedJobsProps) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('landlord.failed_jobs.title')} />
            <TenantAdminNav tenantId={tenant.id} current="failed_jobs" />
            <div className="sgh-container-fixed">
                <div className="flex flex-col gap-2 pb-7.5">
                    <h1 className="text-xl font-medium leading-none text-mono">{t('landlord.failed_jobs.title')}</h1>
                    <p className="text-sm text-secondary-foreground">{t('landlord.failed_jobs.subtitle')}</p>
                </div>
            </div>

            <div className="sgh-container-fixed">
                <div className="sgh-card">
                    <div className="sgh-card-content p-0">
                        {jobs.length === 0 ? (
                            <div className="p-8 text-center text-muted-foreground">{t('landlord.failed_jobs.empty')}</div>
                        ) : (
                            <div className="divide-y">
                                {jobs.map((job) => {
                                    const args = { tenant: tenant.id, scope: job.scope, uuid: job.uuid };

                                    return (
                                        <div key={`${job.scope}-${job.uuid}`} className="flex flex-wrap items-start justify-between gap-4 p-4 text-sm">
                                            <div className="flex min-w-0 flex-col gap-1">
                                                <span className="font-medium">{job.job}</span>
                                                <span className="text-2sm text-secondary-foreground">{t('landlord.failed_jobs.meta', { failed_at: job.failedAt, queue: job.queue })}</span>
                                                <span className="break-words text-2sm text-danger">{job.exception}</span>
                                            </div>
                                            <div className="flex gap-2">
                                                <Form action={retry(args)} options={{ preserveScroll: true }} disableWhileProcessing>
                                                    <button className="sgh-btn sgh-btn-sm sgh-btn-primary" type="submit">
                                                        {t('landlord.failed_jobs.retry')}
                                                    </button>
                                                </Form>
                                                <Form action={discard(args)} options={{ preserveScroll: true }} disableWhileProcessing>
                                                    <button className="sgh-btn sgh-btn-sm sgh-btn-light" type="submit">
                                                        {t('landlord.failed_jobs.discard')}
                                                    </button>
                                                </Form>
                                            </div>
                                        </div>
                                    );
                                })}
                            </div>
                        )}
                    </div>
                </div>
            </div>
        </>
    );
}

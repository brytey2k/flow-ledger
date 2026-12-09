import { Head, Link } from '@inertiajs/react';
import { IconArrowLeft } from '@tabler/icons-react';
import { Card } from '@/components/ui/Card';
import { PageBody, PageHeader } from '@/components/ui/PageHeader';
import { useFormatters } from '@/lib/format';
import { useTranslation } from '@/lib/i18n';
import { index } from '@/routes/activity-log';
import type { ActivityLogShowProps } from '@/generated/data';

export default function Show({ entry, propertiesJson }: ActivityLogShowProps) {
    const { t } = useTranslation();
    const { date, time } = useFormatters();

    return (
        <>
            <Head title={t('activity_log.show.title')} />
            <PageHeader
                title={t('activity_log.show.title')}
                subtitle={entry.description}
                actions={
                    <Link className="sgh-btn sgh-btn-outline" href={index()}>
                        <IconArrowLeft aria-hidden />
                        {t('common.back')}
                    </Link>
                }
            />
            <PageBody>
                <Card title={t('activity_log.show.details_card')} contentClassName="grid gap-4 p-5 lg:grid-cols-2 lg:p-7.5">
                    <div>
                        <p className="text-sm text-muted-foreground">{t('common.event')}</p>
                        <p className="font-mono text-sm text-foreground">{entry.event ?? '—'}</p>
                    </div>

                    <div>
                        <p className="text-sm text-muted-foreground">{t('common.when')}</p>
                        <p className="text-sm text-foreground">
                            {date(entry.createdAt)} {time(entry.createdAt)}
                        </p>
                    </div>

                    <div>
                        <p className="text-sm text-muted-foreground">{t('common.subject')}</p>
                        <p className="text-sm text-foreground">
                            <span className="sgh-badge sgh-badge-sm sgh-badge-outline">{entry.subjectLabel}</span>{' '}
                            {entry.subjectExists ? `#${entry.subjectId}` : <span className="text-muted-foreground italic">{t('common.deleted')}</span>}
                        </p>
                    </div>

                    <div>
                        <p className="text-sm text-muted-foreground">{t('common.performed_by')}</p>
                        <p className="text-sm text-foreground">
                            {entry.causer ? (
                                <>
                                    {entry.causer.name} <span className="text-secondary-foreground">({entry.causer.email})</span>
                                </>
                            ) : (
                                <span className="text-muted-foreground italic">{t('common.system')}</span>
                            )}
                        </p>
                    </div>

                    <div className="lg:col-span-2">
                        <p className="text-sm text-muted-foreground">{t('common.columns.description')}</p>
                        <p className="text-sm text-foreground">{entry.description}</p>
                    </div>

                    <div className="lg:col-span-2">
                        <p className="text-sm text-muted-foreground">{t('activity_log.show.properties')}</p>
                        {propertiesJson === null ? (
                            <p className="text-sm text-muted-foreground italic">{t('activity_log.show.no_properties')}</p>
                        ) : (
                            <pre className="mt-1 overflow-x-auto rounded-lg bg-muted/30 p-4 text-xs">{propertiesJson}</pre>
                        )}
                    </div>
                </Card>
            </PageBody>
        </>
    );
}

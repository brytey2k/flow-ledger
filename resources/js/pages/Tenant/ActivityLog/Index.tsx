import { Form, Head, Link, usePage } from '@inertiajs/react';
import { IconSearchFilled } from '@tabler/icons-react';
import { Card } from '@/components/ui/Card';
import { NativeSelect } from '@/components/ui/Input';
import { PageBody, PageHeader } from '@/components/ui/PageHeader';
import { Pagination } from '@/components/ui/Pagination';
import { useFormatters } from '@/lib/format';
import { useTranslation } from '@/lib/i18n';
import { index, show } from '@/routes/activity-log';
import type { ActivityLogEntryData, ActivityLogIndexProps } from '@/generated/data';

const FILTER_KEYS = ['subject_type', 'event', 'causer'];

export default function Index({ entries, pagination, subjectTypes, filters }: ActivityLogIndexProps) {
    const { t } = useTranslation();
    const { date, time } = useFormatters();
    const { url } = usePage();
    const params = new URL(url, window.location.origin).searchParams;
    const filtered = FILTER_KEYS.some((key) => params.has(key));

    return (
        <>
            <Head title={t('activity_log.title')} />
            <PageHeader title={t('activity_log.title')} subtitle={t('activity_log.subtitle')} />
            <PageBody>
                <Card title={t('activity_log.filters.heading')} contentClassName="p-5">
                    <Form action={index.url()} method="get" className="grid grid-cols-1 gap-4 lg:grid-cols-4">
                        <div>
                            <label className="sgh-form-label mb-1.5 block" htmlFor="subject_type">
                                {t('activity_log.filters.subject_type')}
                            </label>
                            <NativeSelect
                                id="subject_type"
                                name="subject_type"
                                defaultValue={filters.subjectType ?? ''}
                                options={[{ value: '', label: t('activity_log.filters.all_types') }, ...subjectTypes]}
                            />
                        </div>

                        <div>
                            <label className="sgh-form-label mb-1.5 block" htmlFor="event">
                                {t('activity_log.filters.event')}
                            </label>
                            <input
                                id="event"
                                name="event"
                                type="text"
                                className="sgh-input w-full"
                                placeholder={t('activity_log.filters.event_placeholder')}
                                defaultValue={filters.event ?? ''}
                            />
                        </div>

                        <div>
                            <label className="sgh-form-label mb-1.5 block" htmlFor="causer">
                                {t('activity_log.filters.performed_by')}
                            </label>
                            <input
                                id="causer"
                                name="causer"
                                type="text"
                                className="sgh-input w-full"
                                placeholder={t('activity_log.filters.performed_by_placeholder')}
                                defaultValue={filters.causer ?? ''}
                            />
                        </div>

                        <div className="flex items-end gap-2">
                            <button type="submit" className="sgh-btn sgh-btn-primary">
                                <IconSearchFilled aria-hidden />
                                {t('common.filter')}
                            </button>
                            {filtered && (
                                <Link href={index()} className="sgh-btn sgh-btn-light">
                                    {t('common.clear')}
                                </Link>
                            )}
                        </div>
                    </Form>
                </Card>

                <Card
                    title={
                        <>
                            {t('activity_log.entries_heading')}{' '}
                            <span className="ml-2 text-sm font-normal text-secondary-foreground">
                                ({pagination.total} {t('activity_log.total')})
                            </span>
                        </>
                    }
                    contentClassName="p-0"
                >
                    {entries.length === 0 ? (
                        <div className="p-10 text-center text-sm text-secondary-foreground">{t('activity_log.no_entries')}</div>
                    ) : (
                        <>
                            <div className="overflow-x-auto">
                                <table className="sgh-table w-full text-sm">
                                    <thead>
                                        <tr className="border-b border-border">
                                            <th className="px-5 py-3 text-left font-medium text-secondary-foreground">{t('common.when')}</th>
                                            <th className="px-5 py-3 text-left font-medium text-secondary-foreground">{t('common.subject')}</th>
                                            <th className="px-5 py-3 text-left font-medium text-secondary-foreground">{t('common.event')}</th>
                                            <th className="px-5 py-3 text-left font-medium text-secondary-foreground">{t('common.columns.description')}</th>
                                            <th className="px-5 py-3 text-left font-medium text-secondary-foreground">{t('common.performed_by')}</th>
                                            <th className="px-5 py-3 text-left font-medium text-secondary-foreground">{t('common.details')}</th>
                                            <th className="px-5 py-3 text-left font-medium text-secondary-foreground"></th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-border">
                                        {entries.map((entry) => (
                                            <tr key={entry.id} className="hover:bg-muted/30">
                                                <td className="px-5 py-3 whitespace-nowrap text-secondary-foreground">
                                                    {date(entry.createdAt)}
                                                    <br />
                                                    <span className="text-xs">{time(entry.createdAt)}</span>
                                                </td>
                                                <td className="px-5 py-3">
                                                    <SubjectCell entry={entry} />
                                                </td>
                                                <td className="px-5 py-3">
                                                    <EventKey event={entry.event} />
                                                </td>
                                                <td className="px-5 py-3 text-mono">{entry.description}</td>
                                                <td className="px-5 py-3">
                                                    {entry.causer ? (
                                                        <>
                                                            <span className="font-medium text-mono">{entry.causer.name}</span>
                                                            <div className="text-xs text-secondary-foreground">{entry.causer.email}</div>
                                                        </>
                                                    ) : (
                                                        <span className="text-secondary-foreground italic">{t('common.system')}</span>
                                                    )}
                                                </td>
                                                <td className="px-5 py-3">
                                                    {entry.oldStatus !== null && entry.newStatus !== null && (
                                                        <span className="text-xs text-secondary-foreground">
                                                            {entry.oldStatus} → {entry.newStatus}
                                                        </span>
                                                    )}
                                                    {entry.comment !== null && <p className="mt-0.5 text-xs text-secondary-foreground italic">"{entry.comment}"</p>}
                                                    {entry.details.map((detail) => (
                                                        <div key={detail.label} className="text-xs text-secondary-foreground">
                                                            <span className="font-medium">{detail.label}:</span> {detail.value}
                                                        </div>
                                                    ))}
                                                </td>
                                                <td className="px-5 py-3 text-right whitespace-nowrap">
                                                    <Link href={show(entry.id)} className="sgh-btn sgh-btn-sm sgh-btn-outline">
                                                        {t('common.view')}
                                                    </Link>
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>

                            {pagination.lastPage > 1 && (
                                <div className="border-t border-border px-5 py-4">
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

/**
 * The record an entry is about: its kind, and its number while it still exists.
 */
function SubjectCell({ entry }: { entry: ActivityLogEntryData }) {
    const { t } = useTranslation();

    return (
        <>
            <span className="sgh-badge sgh-badge-sm sgh-badge-outline">{entry.subjectLabel}</span>
            {entry.subjectExists ? (
                <div className="mt-0.5 text-xs text-secondary-foreground">#{entry.subjectId}</div>
            ) : (
                <div className="mt-0.5 text-xs text-muted-foreground italic">{t('common.deleted')}</div>
            )}
        </>
    );
}

/**
 * The event's key, coloured by what happened: green for creating and approving, red for deleting and cancelling,
 * amber for rejecting and sending back.
 */
function EventKey({ event }: { event: string | null }) {
    const key = event ?? '';
    const color = key.endsWith('.created') || key.endsWith('.approved')
        ? 'text-success'
        : key.endsWith('.deleted') || key.endsWith('.cancelled')
          ? 'text-destructive'
          : key.endsWith('.rejected') || key.endsWith('.sent_back')
            ? 'text-warning'
            : 'text-secondary-foreground';

    return <span className={`font-mono text-xs ${color}`}>{event ?? '—'}</span>;
}

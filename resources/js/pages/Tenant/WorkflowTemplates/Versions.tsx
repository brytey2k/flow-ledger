import { Head, Link, usePage } from '@inertiajs/react';
import { IconEyeFilled } from '@tabler/icons-react';
import { useMemo } from 'react';
import { BackLink } from '@/components/ui/BackLink';
import { Badge } from '@/components/ui/Badge';
import { PageBody, PageHeader } from '@/components/ui/PageHeader';
import { DataTable, Th } from '@/components/ui/Table';
import { useTranslation } from '@/lib/i18n';
import { show } from '@/routes/workflow-templates';
import type { WorkflowTemplateVersionsProps } from '@/generated/data';

export default function Versions({ template, versions }: WorkflowTemplateVersionsProps) {
    const { t } = useTranslation();
    const { locale, app } = usePage().props;

    /** "Dec 09, 2026 14:30", as Carbon's format('M d, Y H:i') wrote it. */
    const createdAt = useMemo(() => {
        const dateFormat = new Intl.DateTimeFormat(locale.htmlLang, {
            year: 'numeric',
            month: 'short',
            day: '2-digit',
            timeZone: app.timezone,
        });
        const timeFormat = new Intl.DateTimeFormat(locale.htmlLang, {
            hour: '2-digit',
            minute: '2-digit',
            hourCycle: 'h23',
            timeZone: app.timezone,
        });

        return (iso: string) => `${dateFormat.format(new Date(iso))} ${timeFormat.format(new Date(iso))}`;
    }, [locale.htmlLang, app.timezone]);

    return (
        <>
            <Head title={t('workflows.versions.title')} />
            <PageHeader
                title={t('workflows.versions.title')}
                subtitle={`${template.name} • ${t('workflows.versions.subtitle')}`}
                actions={<BackLink href={show(template.id)} label={t('workflows.versions.back')} />}
            />
            <PageBody>
                <div className="sgh-card sgh-card-grid">
                    <DataTable>
                        <thead>
                            <tr>
                                <Th className="min-w-[100px]">{t('workflows.versions.columns.version')}</Th>
                                <Th className="min-w-[160px]">{t('workflows.versions.columns.created_at')}</Th>
                                <Th className="min-w-[120px]">{t('workflows.versions.columns.status')}</Th>
                                <Th className="min-w-[140px]">{t('workflows.versions.columns.total_requests')}</Th>
                                <Th className="min-w-[140px]">{t('workflows.versions.columns.active_requests')}</Th>
                                <Th className="min-w-[100px] text-center">{t('common.columns.actions')}</Th>
                            </tr>
                        </thead>
                        <tbody>
                            {versions.map((version) => (
                                <tr key={version.id}>
                                    <td>
                                        <Badge size="sm" tone="primary">
                                            {version.version}
                                        </Badge>
                                    </td>
                                    <td>
                                        <span className="text-sm text-foreground">{version.createdAt && createdAt(version.createdAt)}</span>
                                    </td>
                                    <td>
                                        {version.isDraft ? (
                                            <Badge size="sm" tone="warning">
                                                {t('workflows.versions.draft')}
                                            </Badge>
                                        ) : version.isCurrent ? (
                                            <Badge size="sm" tone="success">
                                                {t('workflows.versions.current')}
                                            </Badge>
                                        ) : (
                                            <Badge size="sm" outline>
                                                {t('workflows.versions.superseded')}
                                            </Badge>
                                        )}
                                    </td>
                                    <td>
                                        <span className="text-sm text-foreground">{version.instancesCount}</span>
                                    </td>
                                    <td>
                                        <span className="text-sm text-foreground">{version.activeInstancesCount}</span>
                                    </td>
                                    <td className="text-center">
                                        <Link
                                            href={show(version.id)}
                                            className="sgh-btn sgh-btn-sm sgh-btn-outline"
                                            title={t('workflows.show.version_badge', { number: version.version })}
                                            aria-label={t('workflows.show.version_badge', { number: version.version })}
                                        >
                                            <IconEyeFilled aria-hidden />
                                        </Link>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </DataTable>
                </div>
            </PageBody>
        </>
    );
}

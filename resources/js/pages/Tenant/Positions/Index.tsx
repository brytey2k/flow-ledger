import { Head, Link } from '@inertiajs/react';
import { IconFileArrowLeft, IconPencilFilled, IconPlusFilled, IconBriefcaseFilled } from '@tabler/icons-react';
import { Badge } from '@/components/ui/Badge';
import { Card } from '@/components/ui/Card';
import { EmptyState } from '@/components/ui/EmptyState';
import { IndexFilters } from '@/components/ui/IndexFilters';
import { PageBody, PageHeader } from '@/components/ui/PageHeader';
import { DataTable, Th } from '@/components/ui/Table';
import { useFormatters } from '@/lib/format';
import { useTranslation } from '@/lib/i18n';
import { create, edit, importMethod, index } from '@/routes/positions';
import type { PositionsIndexProps } from '@/generated/data';

export default function Index({ positions, query, can }: PositionsIndexProps) {
    const { t, tChoice } = useTranslation();
    const { date } = useFormatters();

    const addButtons = (addLabel: string) => (
        <>
            <Link className="sgh-btn sgh-btn-outline" href={importMethod()}>
                <IconFileArrowLeft aria-hidden />
                {t('positions.import')}
            </Link>
            <Link className="sgh-btn sgh-btn-primary" href={create()}>
                <IconPlusFilled aria-hidden />
                {addLabel}
            </Link>
        </>
    );

    return (
        <>
            <Head title={t('positions.title')} />
            <PageHeader title={t('positions.title')} subtitle={t('positions.subtitle')} actions={can.create && addButtons(t('positions.add_new'))} />
            <PageBody top={<IndexFilters action={index.url()} query={query} searchPlaceholder={t('positions.search_placeholder')} />}>
                <Card
                    title={t('positions.all')}
                    flush
                    actions={
                        <Badge size="sm" outline>
                            {tChoice('positions.count', positions.length)}
                        </Badge>
                    }
                >
                    {positions.length === 0 ? (
                        <EmptyState
                            icon={IconBriefcaseFilled}
                            title={t('positions.empty.heading')}
                            subtitle={t('positions.empty.subtext')}
                            action={can.create && <div className="flex flex-wrap items-center justify-center gap-2">{addButtons(t('positions.buttons.add'))}</div>}
                        />
                    ) : (
                        <DataTable>
                            <thead>
                                <tr>
                                    <Th className="min-w-[80px]">{t('common.columns.id')}</Th>
                                    <Th className="min-w-[250px]">{t('positions.fields.name')}</Th>
                                    <Th className="min-w-[150px]">{t('common.columns.created')}</Th>
                                    <Th className="min-w-[100px] text-center">{t('common.columns.actions')}</Th>
                                </tr>
                            </thead>
                            <tbody>
                                {positions.map((position) => (
                                    <tr key={position.id}>
                                        <td>
                                            <Badge size="sm" tone="primary">
                                                {position.id}
                                            </Badge>
                                        </td>
                                        <td>
                                            <span className="text-sm font-medium leading-none text-mono">{position.name}</span>
                                        </td>
                                        <td>
                                            <span className="text-sm text-foreground">{position.createdAt && date(position.createdAt)}</span>
                                        </td>
                                        <td className="text-center">
                                            {can.manage && (
                                                <Link href={edit(position)} className="sgh-btn sgh-btn-sm sgh-btn-outline">
                                                    <IconPencilFilled aria-hidden />
                                                    {t('common.edit')}
                                                </Link>
                                            )}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </DataTable>
                    )}
                </Card>
            </PageBody>
        </>
    );
}

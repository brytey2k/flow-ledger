import { Head, Link } from '@inertiajs/react';
import { IconFileArrowLeft, IconPencilFilled, IconPlusFilled, IconUsersGroup } from '@tabler/icons-react';
import { Badge } from '@/components/ui/Badge';
import { Card } from '@/components/ui/Card';
import { EmptyState } from '@/components/ui/EmptyState';
import { IndexFilters } from '@/components/ui/IndexFilters';
import { PageBody, PageHeader } from '@/components/ui/PageHeader';
import { DataTable, Th } from '@/components/ui/Table';
import { useFormatters } from '@/lib/format';
import { useTranslation } from '@/lib/i18n';
import { create, edit, importMethod, index } from '@/routes/departments';
import type { DepartmentsIndexProps } from '@/generated/data';

export default function Index({ departments, query, can }: DepartmentsIndexProps) {
    const { t, tChoice } = useTranslation();
    const { date } = useFormatters();

    const addButtons = (addLabel: string) => (
        <>
            <Link className="sgh-btn sgh-btn-outline" href={importMethod()}>
                <IconFileArrowLeft aria-hidden />
                {t('departments.import')}
            </Link>
            <Link className="sgh-btn sgh-btn-primary" href={create()}>
                <IconPlusFilled aria-hidden />
                {addLabel}
            </Link>
        </>
    );

    return (
        <>
            <Head title={t('departments.title')} />
            <PageHeader title={t('departments.title')} subtitle={t('departments.subtitle')} actions={can.create && addButtons(t('departments.add_new'))} />
            <PageBody top={<IndexFilters action={index.url()} query={query} searchPlaceholder={t('departments.search_placeholder')} />}>
                <Card
                    title={t('departments.all')}
                    flush
                    actions={
                        <Badge size="sm" outline>
                            {tChoice('departments.count', departments.length)}
                        </Badge>
                    }
                >
                    {departments.length === 0 ? (
                        <EmptyState
                            icon={IconUsersGroup}
                            title={t('departments.empty.heading')}
                            subtitle={t('departments.empty.subtext')}
                            action={can.create && <div className="flex flex-wrap items-center justify-center gap-2">{addButtons(t('departments.buttons.add'))}</div>}
                        />
                    ) : (
                        <DataTable>
                            <thead>
                                <tr>
                                    <Th className="min-w-[80px]">{t('common.columns.id')}</Th>
                                    <Th className="min-w-[200px]">{t('departments.fields.name')}</Th>
                                    <Th className="min-w-[150px]">{t('common.columns.created')}</Th>
                                    <Th className="min-w-[100px] text-center">{t('common.columns.actions')}</Th>
                                </tr>
                            </thead>
                            <tbody>
                                {departments.map((department) => (
                                    <tr key={department.id}>
                                        <td>
                                            <Badge size="sm" tone="primary">
                                                {department.id}
                                            </Badge>
                                        </td>
                                        <td>
                                            <span className="text-sm font-medium leading-none text-mono">{department.name}</span>
                                        </td>
                                        <td>
                                            <div className="flex flex-col gap-0.5">
                                                <span className="text-sm text-foreground">{department.createdAt && date(department.createdAt)}</span>
                                            </div>
                                        </td>
                                        <td className="text-center">
                                            {can.manage && (
                                                <Link href={edit(department)} className="sgh-btn sgh-btn-sm sgh-btn-outline">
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

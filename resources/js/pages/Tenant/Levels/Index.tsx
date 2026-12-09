import { Head, Link } from '@inertiajs/react';
import { IconEditFilled, IconPlusFilled, IconStack, IconTrashFilled } from '@tabler/icons-react';
import { Badge } from '@/components/ui/Badge';
import { Card } from '@/components/ui/Card';
import { ConfirmButton } from '@/components/ui/ConfirmDialog';
import { EmptyState } from '@/components/ui/EmptyState';
import { IndexFilters } from '@/components/ui/IndexFilters';
import { PageBody, PageHeader } from '@/components/ui/PageHeader';
import { DataTable, Th } from '@/components/ui/Table';
import { useFormatters } from '@/lib/format';
import { useTranslation } from '@/lib/i18n';
import { create, destroy, edit, index } from '@/routes/levels';
import type { LevelsIndexProps } from '@/generated/data';

export default function Index({ levels, query, can }: LevelsIndexProps) {
    const { t, tChoice } = useTranslation();
    const { date, time } = useFormatters();

    const addButton = (label: string) =>
        can.create && (
            <Link className="sgh-btn sgh-btn-primary" href={create()}>
                <IconPlusFilled aria-hidden />
                {label}
            </Link>
        );

    return (
        <>
            <Head title={t('levels.title')} />
            <PageHeader title={t('levels.title')} subtitle={t('levels.subtitle')} actions={addButton(t('levels.add_new'))} />
            <PageBody top={<IndexFilters action={index.url()} query={query} searchPlaceholder={t('levels.search_placeholder')} />}>
                <Card
                    title={t('levels.all')}
                    flush
                    actions={
                        <Badge size="sm" outline>
                            {tChoice('levels.count', levels.length)}
                        </Badge>
                    }
                >
                    {levels.length === 0 ? (
                        <EmptyState icon={IconStack} title={t('levels.empty.heading')} subtitle={t('levels.empty.subtext')} action={addButton(t('levels.buttons.add'))} />
                    ) : (
                        <DataTable>
                            <thead>
                                <tr>
                                    <Th className="min-w-[80px]">{t('common.columns.position')}</Th>
                                    <Th className="min-w-[200px]">{t('levels.fields.name')}</Th>
                                    <Th className="min-w-[120px]">{t('levels.columns.branches')}</Th>
                                    <Th className="min-w-[150px]">{t('common.columns.created')}</Th>
                                    {can.manage && <Th className="min-w-[100px] text-center">{t('common.columns.actions')}</Th>}
                                </tr>
                            </thead>
                            <tbody>
                                {levels.map((level) => (
                                    <tr key={level.id}>
                                        <td>
                                            <Badge size="sm" tone="primary">
                                                {level.position}
                                            </Badge>
                                        </td>
                                        <td>
                                            <span className="text-sm font-medium leading-none text-mono">{level.name}</span>
                                        </td>
                                        <td>
                                            <span className="text-sm text-foreground">{level.branchesCount ?? 0}</span>
                                        </td>
                                        <td>
                                            {level.createdAt && (
                                                <div className="flex flex-col gap-0.5">
                                                    <span className="text-sm text-foreground">{date(level.createdAt)}</span>
                                                    <span className="text-2sm text-secondary-foreground">{time(level.createdAt)}</span>
                                                </div>
                                            )}
                                        </td>
                                        {can.manage && (
                                            <td className="text-center">
                                                <div className="flex items-center justify-center gap-2">
                                                    <Link
                                                        href={edit(level)}
                                                        className="sgh-btn sgh-btn-sm sgh-btn-icon sgh-btn-ghost text-primary"
                                                        title={t('common.edit')}
                                                        aria-label={`${t('common.edit')}: ${level.name}`}
                                                    >
                                                        <IconEditFilled className="text-lg" aria-hidden />
                                                    </Link>
                                                    <ConfirmButton
                                                        action={destroy(level)}
                                                        message={t('levels.confirm_delete_short')}
                                                        confirmLabel={t('common.delete')}
                                                        buttonClassName="sgh-btn sgh-btn-sm sgh-btn-icon sgh-btn-ghost text-danger"
                                                        buttonLabel={`${t('common.delete')}: ${level.name}`}
                                                    >
                                                        <IconTrashFilled className="text-lg" aria-hidden />
                                                    </ConfirmButton>
                                                </div>
                                            </td>
                                        )}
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

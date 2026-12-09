import { Head, Link } from '@inertiajs/react';
import { IconCopy, IconEditFilled, IconPlusFilled, IconShieldCheckFilled, IconTrashFilled } from '@tabler/icons-react';
import { Badge } from '@/components/ui/Badge';
import { Card } from '@/components/ui/Card';
import { ConfirmButton } from '@/components/ui/ConfirmDialog';
import { EmptyState } from '@/components/ui/EmptyState';
import { IndexFilters } from '@/components/ui/IndexFilters';
import { PageBody, PageHeader } from '@/components/ui/PageHeader';
import { DataTable, Th } from '@/components/ui/Table';
import { useFormatters } from '@/lib/format';
import { useTranslation } from '@/lib/i18n';
import { clone, create, destroy, edit, index } from '@/routes/roles';
import type { RolesIndexProps } from '@/generated/data';

export default function Index({ roles, query, clonableRoleIds, can }: RolesIndexProps) {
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
            <Head title={t('roles.title')} />
            <PageHeader title={t('roles.title')} subtitle={t('roles.subtitle')} actions={addButton(t('roles.add_new'))} />
            <PageBody top={<IndexFilters action={index.url()} query={query} searchPlaceholder={t('roles.search_placeholder')} />}>
                <Card
                    title={t('roles.all')}
                    flush
                    actions={
                        <Badge size="sm" outline>
                            {tChoice('roles.count', roles.length)}
                        </Badge>
                    }
                >
                    {roles.length === 0 ? (
                        <EmptyState icon={IconShieldCheckFilled} title={t('roles.empty.heading')} subtitle={t('roles.empty.subtext')} action={addButton(t('roles.buttons.add'))} />
                    ) : (
                        <DataTable>
                            <thead>
                                <tr>
                                    <Th className="min-w-[200px]" sortSlot>
                                        {t('roles.fields.name')}
                                    </Th>
                                    <Th className="min-w-[120px]" sortSlot>
                                        {t('roles.columns.users')}
                                    </Th>
                                    <Th className="min-w-[150px]" sortSlot>
                                        {t('roles.columns.permissions')}
                                    </Th>
                                    <Th className="min-w-[150px]" sortSlot>
                                        {t('common.columns.created')}
                                    </Th>
                                    <Th className="min-w-[100px] text-center">{t('common.columns.actions')}</Th>
                                </tr>
                            </thead>
                            <tbody>
                                {roles.map((role) => (
                                    <tr key={role.id}>
                                        <td>
                                            <span className="text-sm font-medium leading-none text-mono">{role.name}</span>
                                        </td>
                                        <td>
                                            <Badge size="sm" outline>
                                                {tChoice('roles.users_count', role.usersCount ?? 0)}
                                            </Badge>
                                        </td>
                                        <td>
                                            <Badge size="sm" tone="primary">
                                                {tChoice('roles.permissions_count', role.permissionsCount ?? 0)}
                                            </Badge>
                                        </td>
                                        <td>
                                            {role.createdAt && (
                                                <div className="flex flex-col gap-0.5">
                                                    <span className="text-sm text-foreground">{date(role.createdAt)}</span>
                                                    <span className="text-2sm text-secondary-foreground">{time(role.createdAt)}</span>
                                                </div>
                                            )}
                                        </td>
                                        <td className="text-center">
                                            <div className="flex items-center justify-center gap-2">
                                                {can.edit && (
                                                    <Link
                                                        href={edit(role)}
                                                        className="sgh-btn sgh-btn-sm sgh-btn-icon sgh-btn-ghost text-primary"
                                                        title={t('common.edit')}
                                                        aria-label={`${t('common.edit')}: ${role.name}`}
                                                    >
                                                        <IconEditFilled className="text-lg" aria-hidden />
                                                    </Link>
                                                )}
                                                {can.clone && clonableRoleIds.includes(role.id) && (
                                                    <Link
                                                        href={clone(role)}
                                                        className="sgh-btn sgh-btn-sm sgh-btn-icon sgh-btn-ghost text-primary"
                                                        title={t('roles.buttons.clone')}
                                                        aria-label={`${t('roles.buttons.clone')}: ${role.name}`}
                                                    >
                                                        <IconCopy className="text-lg" aria-hidden />
                                                    </Link>
                                                )}
                                                {can.delete && (
                                                    <ConfirmButton
                                                        action={destroy(role)}
                                                        message={t('roles.confirm_delete')}
                                                        confirmLabel={t('common.delete')}
                                                        buttonClassName="sgh-btn sgh-btn-sm sgh-btn-icon sgh-btn-ghost text-danger"
                                                        buttonLabel={`${t('common.delete')}: ${role.name}`}
                                                    >
                                                        <IconTrashFilled className="text-lg" aria-hidden />
                                                    </ConfirmButton>
                                                )}
                                            </div>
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

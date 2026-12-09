import { Form, Head, Link } from '@inertiajs/react';
import { IconCheckFilled, IconInfoSquareFilled } from '@tabler/icons-react';
import { PermissionSelector } from '@/components/permissions/PermissionSelector';
import { BackLink } from '@/components/ui/BackLink';
import { Card } from '@/components/ui/Card';
import { PageBody, PageHeader } from '@/components/ui/PageHeader';
import { useTranslation } from '@/lib/i18n';
import { edit } from '@/routes/roles';
import { update } from '@/routes/roles/permissions';
import type { RolePermissionsProps } from '@/generated/data';

export default function Permissions({ role, permissionGroups, selectedPermissionIds }: RolePermissionsProps) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('roles.permissions.title')} />
            <PageHeader
                title={t('roles.permissions.title')}
                subtitle={t('roles.permissions.subtitle', { role: role.name })}
                actions={<BackLink href={edit(role)} label={t('roles.permissions.back')} />}
            />
            <PageBody>
                <Card title={t('roles.permissions.card')}>
                    <Form action={update(role)} className="grid gap-7" disableWhileProcessing>
                        {({ processing }) => (
                            <>
                                <div className="rounded-lg bg-muted/50 p-4">
                                    <p className="text-sm text-secondary-foreground">
                                        <IconInfoSquareFilled aria-hidden /> {t('roles.permissions.description')}
                                    </p>
                                </div>

                                <PermissionSelector groups={permissionGroups} selectedIds={selectedPermissionIds} />

                                <div className="mt-2 flex items-center justify-start gap-2.5 border-t pt-5">
                                    <button type="submit" className="sgh-btn sgh-btn-primary" disabled={processing}>
                                        <IconCheckFilled aria-hidden />
                                        {t('roles.permissions.update')}
                                    </button>
                                    <Link className="sgh-btn sgh-btn-light" href={edit(role)}>
                                        {t('common.cancel')}
                                    </Link>
                                </div>
                            </>
                        )}
                    </Form>
                </Card>
            </PageBody>
        </>
    );
}

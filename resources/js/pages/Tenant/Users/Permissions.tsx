import { Form, Head, Link } from '@inertiajs/react';
import { IconCheckFilled, IconInfoSquareFilled } from '@tabler/icons-react';
import { PermissionSelector } from '@/components/permissions/PermissionSelector';
import { BackLink } from '@/components/ui/BackLink';
import { Card } from '@/components/ui/Card';
import { PageBody, PageHeader } from '@/components/ui/PageHeader';
import { useTranslation } from '@/lib/i18n';
import { edit } from '@/routes/users';
import { update } from '@/routes/users/permissions';
import type { UserPermissionsProps } from '@/generated/data';

export default function Permissions({ user, permissionGroups, selectedPermissionIds }: UserPermissionsProps) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('users.permissions.title')} />
            <PageHeader
                title={t('users.permissions.title')}
                subtitle={t('users.permissions.subtitle', { name: `${user.firstName} ${user.lastName}` })}
                actions={<BackLink href={edit(user)} label={t('users.permissions.back')} />}
            />
            <PageBody>
                <Card title={t('users.permissions.card')}>
                    <Form action={update(user)} className="grid gap-7" disableWhileProcessing>
                        {({ processing }) => (
                            <>
                                <div className="rounded-lg bg-muted/50 p-4">
                                    <p className="text-sm text-secondary-foreground">
                                        <IconInfoSquareFilled aria-hidden /> {t('users.permissions.description')}
                                    </p>
                                </div>

                                <PermissionSelector groups={permissionGroups} selectedIds={selectedPermissionIds} />

                                <div className="mt-2 flex items-center justify-start gap-2.5 border-t pt-5">
                                    <button type="submit" className="sgh-btn sgh-btn-primary" disabled={processing}>
                                        <IconCheckFilled aria-hidden />
                                        {t('users.permissions.update')}
                                    </button>
                                    <Link className="sgh-btn sgh-btn-light" href={edit(user)}>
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

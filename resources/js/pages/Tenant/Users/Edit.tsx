import { Form, Head, Link } from '@inertiajs/react';
import { IconCheckFilled, IconShieldCheckFilled, IconTrashFilled } from '@tabler/icons-react';
import { BackLink } from '@/components/ui/BackLink';
import { Card } from '@/components/ui/Card';
import { ConfirmButton } from '@/components/ui/ConfirmDialog';
import { PageBody, PageHeader } from '@/components/ui/PageHeader';
import { UserIdentityFields, UserRoleCheckboxes } from '@/components/users/UserFields';
import { useTranslation } from '@/lib/i18n';
import { destroy, index, update } from '@/routes/users';
import { edit as editPermissions } from '@/routes/users/permissions';
import type { UserEditProps } from '@/generated/data';

export default function Edit({ user, roleIds, options, can }: UserEditProps) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('users.edit_title')} />
            <PageHeader title={t('users.edit_title')} subtitle={t('users.edit_subtitle')} actions={<BackLink href={index()} label={t('users.back')} />} />
            <PageBody>
                <Card title={t('users.details_card')}>
                    <Form id="edit-user-form" action={update(user)} className="grid gap-7" disableWhileProcessing>
                        {({ errors }) => (
                            <div className="grid grid-cols-1 gap-5 lg:grid-cols-2">
                                <UserIdentityFields errors={errors} firstName={user.firstName} lastName={user.lastName} email={user.email} emailPlaceholder={false} />
                                <UserRoleCheckboxes roles={options.roles} checkedIds={roleIds} error={errors.roles} />
                            </div>
                        )}
                    </Form>

                    <div className="mt-2 flex items-center justify-between gap-2.5 pt-5">
                        <div className="flex items-center gap-2.5">
                            <button type="submit" form="edit-user-form" className="sgh-btn sgh-btn-primary">
                                <IconCheckFilled aria-hidden />
                                {t('users.buttons.update')}
                            </button>
                            {can.managePermissions && (
                                <Link className="sgh-btn sgh-btn-outline" href={editPermissions(user)}>
                                    <IconShieldCheckFilled aria-hidden />
                                    {t('users.buttons.manage_perms')}
                                </Link>
                            )}
                            <Link className="sgh-btn sgh-btn-light" href={index()}>
                                {t('common.cancel')}
                            </Link>
                        </div>
                        {can.delete && (
                            <ConfirmButton action={destroy(user)} message={t('users.confirm_delete')} confirmLabel={t('users.buttons.delete')} buttonClassName="sgh-btn sgh-btn-danger">
                                <IconTrashFilled aria-hidden />
                                {t('users.buttons.delete')}
                            </ConfirmButton>
                        )}
                    </div>
                </Card>
            </PageBody>
        </>
    );
}

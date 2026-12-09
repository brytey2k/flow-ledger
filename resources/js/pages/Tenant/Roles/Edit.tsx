import { Form, Head, Link } from '@inertiajs/react';
import { IconCheckFilled, IconShieldCheckFilled, IconTrashFilled } from '@tabler/icons-react';
import { BackLink } from '@/components/ui/BackLink';
import { Card } from '@/components/ui/Card';
import { ConfirmButton } from '@/components/ui/ConfirmDialog';
import { Field } from '@/components/ui/Field';
import { Input } from '@/components/ui/Input';
import { PageBody, PageHeader } from '@/components/ui/PageHeader';
import { useTranslation } from '@/lib/i18n';
import { destroy, index, update } from '@/routes/roles';
import { edit as editPermissions } from '@/routes/roles/permissions';
import type { RoleEditProps } from '@/generated/data';

export default function Edit({ role, can }: RoleEditProps) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('roles.edit_title')} />
            <PageHeader title={t('roles.edit_title')} subtitle={t('roles.edit_subtitle')} actions={<BackLink href={index()} label={t('roles.back')} />} />
            <PageBody>
                <Card title={t('roles.details_card')}>
                    <Form id="update-role-form" action={update(role)} className="grid gap-7" disableWhileProcessing>
                        {({ errors }) => (
                            <div className="grid grid-cols-1 gap-5">
                                <Field label={t('roles.fields.name')} hint={t('roles.fields.name_hint')} error={errors.name} required>
                                    <Input id="name" name="name" type="text" defaultValue={role.name} placeholder={t('roles.fields.name_placeholder')} required />
                                </Field>
                            </div>
                        )}
                    </Form>

                    <div className="mt-2 flex items-center justify-between gap-2.5 pt-5">
                        <div className="flex items-center gap-2.5">
                            <button type="submit" form="update-role-form" className="sgh-btn sgh-btn-primary">
                                <IconCheckFilled aria-hidden />
                                {t('roles.buttons.update')}
                            </button>
                            {can.managePermissions && (
                                <Link className="sgh-btn sgh-btn-outline" href={editPermissions(role)}>
                                    <IconShieldCheckFilled aria-hidden />
                                    {t('roles.buttons.manage_perms')}
                                </Link>
                            )}
                            <Link className="sgh-btn sgh-btn-light" href={index()}>
                                {t('common.cancel')}
                            </Link>
                        </div>
                        {can.delete && (
                            <ConfirmButton action={destroy(role)} message={t('roles.confirm_delete')} confirmLabel={t('roles.buttons.delete')} buttonClassName="sgh-btn sgh-btn-danger">
                                <IconTrashFilled aria-hidden />
                                {t('roles.buttons.delete')}
                            </ConfirmButton>
                        )}
                    </div>
                </Card>
            </PageBody>
        </>
    );
}

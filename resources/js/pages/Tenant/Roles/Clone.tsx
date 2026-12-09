import { Form, Head, Link } from '@inertiajs/react';
import { IconCopy } from '@tabler/icons-react';
import { BackLink } from '@/components/ui/BackLink';
import { Card } from '@/components/ui/Card';
import { Field } from '@/components/ui/Field';
import { Input } from '@/components/ui/Input';
import { PageBody, PageHeader } from '@/components/ui/PageHeader';
import { useTranslation } from '@/lib/i18n';
import { index } from '@/routes/roles';
import { store } from '@/routes/roles/clone';
import type { RoleCloneProps } from '@/generated/data';

export default function Clone({ role }: RoleCloneProps) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('roles.clone_title')} />
            <PageHeader
                title={t('roles.clone_title')}
                subtitle={t('roles.clone_subtitle', { name: role.name, count: role.permissionsCount ?? 0 })}
                actions={<BackLink href={index()} label={t('roles.back')} />}
            />
            <PageBody>
                <Card title={t('roles.details_card')}>
                    <Form action={store(role)} className="grid gap-7" disableWhileProcessing>
                        {({ errors, processing }) => (
                            <>
                                <div className="grid grid-cols-1 gap-5 lg:grid-cols-2">
                                    <Field label={t('roles.fields.name')} hint={t('roles.fields.clone_name_hint')} error={errors.name} required>
                                        <Input id="name" name="name" type="text" defaultValue={t('roles.clone_default_name', { name: role.name })} required />
                                    </Field>
                                </div>
                                <div className="mt-2 flex items-center justify-start gap-2.5 pt-5">
                                    <button type="submit" className="sgh-btn sgh-btn-primary" disabled={processing}>
                                        <IconCopy aria-hidden />
                                        {t('roles.buttons.clone')}
                                    </button>
                                    <Link className="sgh-btn sgh-btn-light" href={index()}>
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

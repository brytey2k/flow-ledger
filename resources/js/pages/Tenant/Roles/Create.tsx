import { Form, Head, Link } from '@inertiajs/react';
import { IconPlusFilled } from '@tabler/icons-react';
import { BackLink } from '@/components/ui/BackLink';
import { Card } from '@/components/ui/Card';
import { Field } from '@/components/ui/Field';
import { Input } from '@/components/ui/Input';
import { PageBody, PageHeader } from '@/components/ui/PageHeader';
import { useTranslation } from '@/lib/i18n';
import { index, store } from '@/routes/roles';

export default function Create() {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('roles.create_title')} />
            <PageHeader title={t('roles.create_title')} subtitle={t('roles.create_subtitle')} actions={<BackLink href={index()} label={t('roles.back')} />} />
            <PageBody>
                <Card title={t('roles.details_card')}>
                    <Form action={store()} className="grid gap-7" disableWhileProcessing>
                        {({ errors, processing }) => (
                            <>
                                <div className="grid grid-cols-1 gap-5 lg:grid-cols-2">
                                    <Field label={t('roles.fields.name')} hint={t('roles.fields.name_hint')} error={errors.name} required>
                                        <Input id="name" name="name" type="text" placeholder={t('roles.fields.name_placeholder')} required />
                                    </Field>
                                    <Field label={t('roles.fields.guard')} hint={t('roles.fields.guard_hint')} error={errors.guard_name}>
                                        <Input id="guard_name" name="guard_name" type="text" defaultValue="web" readOnly />
                                    </Field>
                                </div>
                                <div className="mt-2 flex items-center justify-start gap-2.5 pt-5">
                                    <button type="submit" className="sgh-btn sgh-btn-primary" disabled={processing}>
                                        <IconPlusFilled aria-hidden />
                                        {t('roles.buttons.create')}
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

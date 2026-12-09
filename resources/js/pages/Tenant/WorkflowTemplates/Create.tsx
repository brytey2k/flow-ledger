import { Form, Head, Link } from '@inertiajs/react';
import { IconPlusFilled } from '@tabler/icons-react';
import { BackLink } from '@/components/ui/BackLink';
import { Card } from '@/components/ui/Card';
import { Field } from '@/components/ui/Field';
import { Input, NativeSelect } from '@/components/ui/Input';
import { PageBody, PageHeader } from '@/components/ui/PageHeader';
import { useTranslation } from '@/lib/i18n';
import { index, store } from '@/routes/workflow-templates';
import type { WorkflowTemplateCreateProps } from '@/generated/data';

export default function Create({ branches }: WorkflowTemplateCreateProps) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('workflows.create_title')} />
            <PageHeader
                title={t('workflows.create_title')}
                subtitle={t('workflows.create_subtitle')}
                actions={<BackLink href={index()} label={t('workflows.back')} />}
            />
            <PageBody>
                <Card title={t('workflows.details_card')}>
                    <Form action={store()} className="grid gap-7" disableWhileProcessing>
                        {({ errors, processing }) => (
                            <>
                                <div className="grid grid-cols-1 gap-5 lg:grid-cols-2">
                                    <Field label={t('workflows.fields.name')} error={errors.name} required>
                                        <Input id="name" name="name" type="text" placeholder={t('workflows.fields.name_placeholder')} />
                                    </Field>
                                    <Field label={t('workflows.fields.type')} hint={t('workflows.fields.type_hint')} error={errors.type} required>
                                        <NativeSelect
                                            id="type"
                                            name="type"
                                            defaultValue=""
                                            options={[
                                                {
                                                    value: '',
                                                    label: t('workflows.fields.select_type'),
                                                },
                                                {
                                                    value: 'advance',
                                                    label: t('workflows.fields.type_advance'),
                                                },
                                                {
                                                    value: 'expense',
                                                    label: t('workflows.fields.type_expense'),
                                                },
                                                {
                                                    value: 'retirement',
                                                    label: t('workflows.fields.type_retirement'),
                                                },
                                            ]}
                                        />
                                    </Field>
                                    <Field label={t('workflows.fields.branch')} hint={t('workflows.fields.branch_hint')} error={errors.branch_id}>
                                        <NativeSelect
                                            id="branch_id"
                                            name="branch_id"
                                            defaultValue=""
                                            options={[
                                                {
                                                    value: '',
                                                    label: t('workflows.fields.branch_master'),
                                                },
                                                ...branches,
                                            ]}
                                        />
                                    </Field>
                                </div>
                                <div className="mt-2 flex items-center justify-start gap-2.5 pt-5">
                                    <button type="submit" className="sgh-btn sgh-btn-primary" disabled={processing}>
                                        <IconPlusFilled aria-hidden />
                                        {t('workflows.buttons.create')}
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

import { Form, Head, Link } from '@inertiajs/react';
import { IconCheckFilled, IconTrashFilled } from '@tabler/icons-react';
import { typeLabel } from '@/components/workflows/templateType';
import { BackLink } from '@/components/ui/BackLink';
import { Badge } from '@/components/ui/Badge';
import { Card } from '@/components/ui/Card';
import { ConfirmButton } from '@/components/ui/ConfirmDialog';
import { Field } from '@/components/ui/Field';
import { Input } from '@/components/ui/Input';
import { PageBody, PageHeader } from '@/components/ui/PageHeader';
import { useTranslation } from '@/lib/i18n';
import { destroy, show, update } from '@/routes/workflow-templates';
import type { WorkflowTemplateEditProps } from '@/generated/data';

export default function Edit({ template, can }: WorkflowTemplateEditProps) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('workflows.edit_title')} />
            <PageHeader
                title={t('workflows.edit_title')}
                subtitle={template.name}
                actions={<BackLink href={show(template.id)} label={t('workflows.back')} />}
            />
            <PageBody>
                <Card title={t('workflows.details_card')}>
                    <Form action={update(template.id)} className="grid gap-7" disableWhileProcessing>
                        {({ errors, processing }) => (
                            <>
                                <div className="grid grid-cols-1 gap-5 lg:grid-cols-2">
                                    <Field label={t('workflows.fields.name')} error={errors.name} required>
                                        <Input id="name" name="name" type="text" defaultValue={template.name} />
                                    </Field>
                                    <div>
                                        <span className="sgh-form-label mb-2 block">{t('workflows.fields.type')}</span>
                                        <div>
                                            <Badge size="sm" outline>
                                                {typeLabel(template.type, t)}
                                            </Badge>
                                        </div>
                                    </div>
                                    <div>
                                        <span className="sgh-form-label mb-2 block">{t('workflows.fields.branch')}</span>
                                        <div>
                                            <Badge size="sm" outline>
                                                {template.branchName ?? t('workflows.fields.branch_master')}
                                            </Badge>
                                        </div>
                                    </div>
                                </div>
                                <div className="text-xs text-muted-foreground">{t('workflows.identity_locked_hint')}</div>
                                <div className="mt-2 flex items-center justify-between pt-5">
                                    <div className="flex items-center gap-2.5">
                                        <button type="submit" className="sgh-btn sgh-btn-primary" disabled={processing}>
                                            <IconCheckFilled aria-hidden />
                                            {t('workflows.buttons.update')}
                                        </button>
                                        <Link className="sgh-btn sgh-btn-light" href={show(template.id)}>
                                            {t('common.cancel')}
                                        </Link>
                                    </div>
                                    {can.delete && (
                                        <ConfirmButton
                                            action={destroy(template.id)}
                                            message={t('workflows.confirm_delete')}
                                            confirmLabel={t('workflows.buttons.delete')}
                                            buttonClassName="sgh-btn sgh-btn-danger"
                                        >
                                            <IconTrashFilled aria-hidden />
                                            {t('workflows.buttons.delete')}
                                        </ConfirmButton>
                                    )}
                                </div>
                            </>
                        )}
                    </Form>
                </Card>
            </PageBody>
        </>
    );
}

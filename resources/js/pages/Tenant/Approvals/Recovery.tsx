import { Form, Head, Link } from '@inertiajs/react';
import { IconAlertTriangle, IconArrowLeft, IconCheckFilled } from '@tabler/icons-react';
import { Field } from '@/components/ui/Field';
import { NativeSelect, Textarea } from '@/components/ui/Input';
import { useTranslation } from '@/lib/i18n';
import { store } from '@/routes/approvals/recovery';
import type { ApprovalRecoveryProps } from '@/generated/data';

export default function Recovery({ instanceStageId, requestUrl, workflowName, stageName, roles }: ApprovalRecoveryProps) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('workflows.separation.recovery_title')} />
            <div className="sgh-container-fixed">
                <div className="flex flex-wrap items-center justify-between gap-5 pb-7.5 lg:items-end">
                    <div className="flex flex-col justify-center gap-2">
                        <h1 className="text-xl font-medium leading-none text-mono">{t('workflows.separation.recovery_title')}</h1>
                        <p className="text-sm text-secondary-foreground">
                            {workflowName} › {stageName}
                        </p>
                    </div>
                    <Link className="sgh-btn sgh-btn-outline" href={requestUrl}>
                        <IconArrowLeft className="rtl:rotate-180" aria-hidden />
                        {t('common.back')}
                    </Link>
                </div>

                <div className="grid max-w-3xl gap-5">
                    <div className="sgh-alert sgh-alert-light sgh-alert-warning">
                        <span className="sgh-alert-icon">
                            <IconAlertTriangle className="text-xl" aria-hidden />
                        </span>
                        <div className="sgh-alert-content">
                            <div className="font-medium text-mono">{t('workflows.separation.recovery_scope_heading')}</div>
                            <div className="sgh-alert-description">{t('workflows.separation.recovery_scope_body')}</div>
                        </div>
                    </div>

                    <div className="sgh-card">
                        <div className="sgh-card-header">
                            <h2 className="sgh-card-title">{t('workflows.separation.recovery_form_heading')}</h2>
                        </div>
                        <div className="sgh-card-content p-5 lg:p-7.5">
                            <Form action={store(instanceStageId)} className="grid gap-5" disableWhileProcessing>
                                {({ errors, processing }) => (
                                    <>
                                        <Field
                                            label={t('workflows.separation.recovery_role')}
                                            hint={t('workflows.separation.recovery_role_hint')}
                                            error={errors.role_id}
                                            required
                                        >
                                            <NativeSelect
                                                id="role_id"
                                                name="role_id"
                                                required
                                                defaultValue=""
                                                options={[
                                                    {
                                                        value: '',
                                                        label: t('workflows.separation.select_recovery_role'),
                                                    },
                                                    ...roles,
                                                ]}
                                            />
                                        </Field>
                                        <Field
                                            label={t('workflows.separation.recovery_reason')}
                                            hint={t('workflows.separation.recovery_reason_hint')}
                                            error={errors.reason}
                                            required
                                        >
                                            <Textarea id="reason" name="reason" rows={4} maxLength={1000} required />
                                        </Field>
                                        <div className="flex flex-wrap gap-2.5">
                                            <button type="submit" className="sgh-btn sgh-btn-warning" disabled={processing}>
                                                <IconCheckFilled aria-hidden />
                                                {t('workflows.separation.apply_recovery_and_retry')}
                                            </button>
                                            <Link className="sgh-btn sgh-btn-light" href={requestUrl}>
                                                {t('common.cancel')}
                                            </Link>
                                        </div>
                                    </>
                                )}
                            </Form>
                        </div>
                    </div>
                </div>
            </div>
        </>
    );
}

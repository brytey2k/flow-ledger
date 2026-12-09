import { Form, Link } from '@inertiajs/react';
import { IconAlertTriangle, IconCheckFilled } from '@tabler/icons-react';
import { cn } from '@/lib/cn';
import { useTranslation } from '@/lib/i18n';
import { retry } from '@/routes/approvals';
import { create as createRecovery, template as repairTemplate } from '@/routes/approvals/recovery';
import { show as showTemplate } from '@/routes/workflow-templates';
import type { WorkflowStageAbilities, WorkflowStageSummaryData } from '@/generated/data';

/**
 * How a stage with no independent approver is being unblocked, under its name in a request's approval progress, as
 * <x-workflow-stage-recovery> drew it: for a blocked stage, retrying or adding a one-request fallback; once a recovery
 * fallback is in place, whether the main workflow still needs it adding, has it in a draft, or has it published.
 */
export function WorkflowStageRecovery({ stage, can }: { stage: WorkflowStageSummaryData; can: WorkflowStageAbilities }) {
    const { t } = useTranslation();
    const hasRecoveryRoles = stage.recoveryRoleNames.length > 0;
    const repairComplete = stage.templateRepairRoles.length === 0 && stage.draftTemplateId === null;

    return (
        <>
            {stage.status === 'blocked' && (
                <div className="mt-2 flex flex-col gap-2">
                    <span className="text-xs text-warning">{t('workflows.separation.no_independent_approver')}</span>
                    {can.editWorkflowTemplate ? (
                        <div className="flex flex-wrap gap-2">
                            <Form action={retry(stage.id)}>
                                {({ processing }) => (
                                    <button type="submit" className="sgh-btn sgh-btn-sm sgh-btn-outline" disabled={processing}>
                                        {t('workflows.separation.retry')}
                                    </button>
                                )}
                            </Form>
                            <Link href={createRecovery(stage.id)} className="sgh-btn sgh-btn-sm sgh-btn-warning">
                                {t('workflows.separation.add_recovery_fallback')}
                            </Link>
                        </div>
                    ) : (
                        <span className="text-xs text-muted-foreground">{t('workflows.separation.contact_workflow_admin')}</span>
                    )}
                </div>
            )}

            {hasRecoveryRoles && (
                <div
                    className={cn(
                        'mt-3 rounded-lg border p-3',
                        repairComplete ? 'border-success/40 bg-success/10' : 'border-warning/40 bg-warning/10',
                    )}
                >
                    <div className="flex gap-2">
                        {repairComplete ? (
                            <IconCheckFilled className="mt-0.5 shrink-0 text-success" aria-hidden />
                        ) : (
                            <IconAlertTriangle className="mt-0.5 shrink-0 text-warning" aria-hidden />
                        )}
                        <div className="flex flex-col gap-2">
                            {stage.templateRepairRoles.length > 0 ? (
                                <>
                                    <div>
                                        <div className="text-xs font-medium text-mono">
                                            {t('workflows.separation.template_repair_required_heading')}
                                        </div>
                                        <p className="mt-1 text-xs text-secondary-foreground">
                                            {t('workflows.separation.template_repair_required_body')}
                                        </p>
                                    </div>
                                    {can.editWorkflowTemplate ? (
                                        <div className="flex flex-wrap gap-2">
                                            {stage.templateRepairRoles.map((role) => (
                                                <Form key={role.id} action={repairTemplate(stage.id)}>
                                                    {({ processing }) => (
                                                        <>
                                                            <input type="hidden" name="role_id" value={role.id} />
                                                            <button
                                                                type="submit"
                                                                className="sgh-btn sgh-btn-sm sgh-btn-warning"
                                                                disabled={processing}
                                                            >
                                                                {t('workflows.separation.update_main_workflow', {
                                                                    role: role.name,
                                                                })}
                                                            </button>
                                                        </>
                                                    )}
                                                </Form>
                                            ))}
                                        </div>
                                    ) : (
                                        <p className="text-xs text-muted-foreground">
                                            {t('workflows.separation.contact_workflow_admin_for_template')}
                                        </p>
                                    )}
                                </>
                            ) : stage.draftTemplateId !== null ? (
                                <>
                                    <div>
                                        <div className="text-xs font-medium text-mono">{t('workflows.separation.template_repair_draft_heading')}</div>
                                        <p className="mt-1 text-xs text-secondary-foreground">
                                            {t('workflows.separation.template_repair_draft_body')}
                                        </p>
                                    </div>
                                    {can.accessWorkflowTemplates && (
                                        <Link href={showTemplate(stage.draftTemplateId)} className="sgh-btn sgh-btn-sm sgh-btn-warning w-fit">
                                            {t('workflows.separation.review_workflow_draft')}
                                        </Link>
                                    )}
                                </>
                            ) : (
                                <div>
                                    <div className="text-xs font-medium text-mono">{t('workflows.separation.template_repair_complete_heading')}</div>
                                    <p className="mt-1 text-xs text-secondary-foreground">
                                        {t('workflows.separation.template_repair_complete_body')}
                                    </p>
                                </div>
                            )}
                        </div>
                    </div>
                </div>
            )}
        </>
    );
}

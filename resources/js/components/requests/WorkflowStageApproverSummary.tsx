import { Link } from '@inertiajs/react';
import { cn } from '@/lib/cn';
import { useTranslation } from '@/lib/i18n';
import { eligibleApprovers } from '@/routes/approvals';
import type { WorkflowStageAbilities, WorkflowStageSummaryData } from '@/generated/data';

/**
 * Who may approve an active stage, under its name in a request's approval progress, as
 * <x-workflow-stage-approver-summary> drew it: the roles it draws on, any recovery fallback, how many users are
 * eligible (with a link to them for workflow administrators) and whether the viewer is one. Nothing for other stages.
 */
export function WorkflowStageApproverSummary({ stage, can }: { stage: WorkflowStageSummaryData; can: WorkflowStageAbilities }) {
    const { t, tChoice } = useTranslation();
    const { eligibility } = stage;

    if (eligibility === null) {
        return null;
    }

    return (
        <div className="mt-1 flex flex-col gap-1.5 text-xs">
            <div className="flex flex-wrap items-center gap-x-2 gap-y-1 text-secondary-foreground">
                {eligibility.roleNames.length > 0 && (
                    <span>
                        {t(eligibility.isFallback ? 'workflows.separation.fallback_approvers' : 'workflows.separation.primary_approvers', {
                            roles: eligibility.roleNames.join(', '),
                        })}
                    </span>
                )}
                {stage.recoveryRoleNames.length > 0 && (
                    <span className="sgh-badge sgh-badge-sm sgh-badge-warning">
                        {t('workflows.separation.recovery_approvers', {
                            roles: stage.recoveryRoleNames.join(', '),
                        })}
                    </span>
                )}
            </div>

            <div className="flex flex-wrap items-center gap-x-2 gap-y-1">
                <span className="font-medium text-mono">{tChoice('workflows.separation.eligible_approver_count', eligibility.eligibleCount)}</span>
                {can.editWorkflowTemplate && (
                    <Link
                        href={eligibleApprovers(stage.id)}
                        className="font-medium text-primary hover:underline focus-visible:outline-2 focus-visible:outline-offset-2"
                    >
                        {t('workflows.separation.view_eligible_approvers')}
                    </Link>
                )}
            </div>

            <span className={cn(eligibility.canCurrentUserAct ? 'text-success' : 'text-muted-foreground')}>
                {t(eligibility.canCurrentUserAct ? 'workflows.separation.you_can_act' : 'workflows.separation.you_cannot_act')}
            </span>
        </div>
    );
}

<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Models\Role;
use App\Models\Tenant\WorkflowInstanceStage;
use App\Models\Tenant\WorkflowStage;
use App\Services\WorkflowApproverResolver;
use Illuminate\Database\Eloquent\Model;
use Spatie\LaravelData\Data;

/**
 * A stage of a request's workflow in the request page's approval progress list, with who may approve it and, for a
 * blocked or recovered stage, what has been done to unblock it.
 */
final class WorkflowStageSummaryData extends Data
{
    /**
     * @param int $id the instance stage's id
     * @param string $name
     * @param string $status pending, active, approved, rejected, sent_back, skipped, cancelled or blocked
     * @param WorkflowStageEligibilityData|null $eligibility set for active stages only
     * @param list<string> $recoveryRoleNames roles added to this request's stage as recovery fallbacks
     * @param list<WorkflowRecoveryRoleData> $templateRepairRoles recovery roles the main workflow still needs adding
     * @param int|null $draftTemplateId the workflow draft prepared with a recovery role, awaiting publication
     */
    public function __construct(
        public int $id,
        public string $name,
        public string $status,
        public WorkflowStageEligibilityData|null $eligibility,
        public array $recoveryRoleNames,
        public array $templateRepairRoles,
        public int|null $draftTemplateId,
    ) {}

    /**
     * @param WorkflowInstanceStage $instanceStage
     * @param array{eligible_count: int, can_current_user_act: bool}|null $eligibility
     */
    public static function fromModel(WorkflowInstanceStage $instanceStage, array|null $eligibility): self
    {
        /** @var WorkflowStage $stage */
        $stage = $instanceStage->stage;
        $isFallback = $instanceStage->approver_pool === WorkflowApproverResolver::FallbackPool;
        $configuredRoles = $isFallback ? $stage->fallbackRoles : $stage->roles;

        $recoveryRoles = $instanceStage->recoveryRoles;
        $draftRole = $recoveryRoles->first(fn(Role $role): bool => self::pivotValue($role, 'template_repair_status') === 'draft');
        $draftTemplateId = $draftRole === null ? null : self::pivotValue($draftRole, 'prepared_workflow_template_id');

        return new self(
            id: $instanceStage->id,
            name: $stage->name,
            status: $instanceStage->status,
            eligibility: $eligibility === null ? null : new WorkflowStageEligibilityData(
                isFallback: $isFallback,
                roleNames: array_values($configuredRoles->map(fn(Role $role): string => $role->name)->all()),
                eligibleCount: $eligibility['eligible_count'],
                canCurrentUserAct: $eligibility['can_current_user_act'],
            ),
            recoveryRoleNames: array_values($recoveryRoles->map(fn(Role $role): string => $role->name)->all()),
            templateRepairRoles: array_values($recoveryRoles
                ->filter(fn(Role $role): bool => self::pivotValue($role, 'template_repair_status') === 'required')
                ->map(fn(Role $role): WorkflowRecoveryRoleData => new WorkflowRecoveryRoleData(id: $role->id, name: $role->name))
                ->all()),
            draftTemplateId: is_numeric($draftTemplateId) ? (int) $draftTemplateId : null,
        );
    }

    /**
     * A column of the recovery role's link to the stage.
     *
     * @param Role $role
     * @param string $column
     */
    private static function pivotValue(Role $role, string $column): mixed
    {
        $pivot = $role->getRelationValue('pivot');

        return $pivot instanceof Model ? $pivot->getAttribute($column) : null;
    }
}

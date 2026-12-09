<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Models\Role;
use App\Models\Tenant\WorkflowParallelGroup;
use App\Models\Tenant\WorkflowStage;
use Spatie\LaravelData\Data;

/**
 * An approval stage of a workflow template, as the template's page lists it.
 */
final class WorkflowStageData extends Data
{
    /**
     * @param int $id
     * @param string $name
     * @param int $displayOrder
     * @param list<string> $roleNames the roles whose holders approve the stage
     * @param list<string> $fallbackRoleNames the roles used when every primary approver is excluded
     * @param WorkflowParallelGroupData|null $parallelGroup
     * @param string|null $skipBelowAmount
     * @param bool $scopeToBranch
     * @param bool $scopeToDepartment
     */
    public function __construct(
        public int $id,
        public string $name,
        public int $displayOrder,
        public array $roleNames,
        public array $fallbackRoleNames,
        public WorkflowParallelGroupData|null $parallelGroup,
        /** The request total below which the stage is skipped, without a currency: "500.00"; null when never skipped. */
        public string|null $skipBelowAmount,
        public bool $scopeToBranch,
        public bool $scopeToDepartment,
    ) {}

    public static function fromModel(WorkflowStage $stage): self
    {
        /** @var WorkflowParallelGroup|null $group */
        $group = $stage->parallelGroup;

        return new self(
            id: $stage->id,
            name: $stage->name,
            displayOrder: $stage->display_order,
            roleNames: array_values($stage->roles->map(fn(Role $role): string => $role->name)->all()),
            fallbackRoleNames: array_values($stage->fallbackRoles->map(fn(Role $role): string => $role->name)->all()),
            parallelGroup: $group === null ? null : WorkflowParallelGroupData::fromModel($group),
            skipBelowAmount: $stage->skip_below_amount === null ? null : number_format((float) $stage->skip_below_amount, 2),
            scopeToBranch: (bool) $stage->scope_to_branch,
            scopeToDepartment: (bool) $stage->scope_to_department,
        );
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Models\Role;
use App\Models\Tenant\WorkflowStage;
use Spatie\LaravelData\Data;

/**
 * A stage's settings as the stage form fills its fields with them.
 */
final class WorkflowStageFormData extends Data
{
    /**
     * @param int $id
     * @param string $name
     * @param int $displayOrder
     * @param string|null $skipBelowAmount
     * @param int|null $parallelGroupId
     * @param list<int> $roleIds
     * @param list<int> $fallbackRoleIds
     * @param bool $scopeToDepartment
     * @param bool $scopeToBranch
     * @param bool $allowSendBack
     * @param bool $allowDocumentRequests
     */
    public function __construct(
        public int $id,
        public string $name,
        public int $displayOrder,
        /** As the amount field shows it: "500.00"; null when the stage is never skipped. */
        public string|null $skipBelowAmount,
        public int|null $parallelGroupId,
        public array $roleIds,
        public array $fallbackRoleIds,
        public bool $scopeToDepartment,
        public bool $scopeToBranch,
        public bool $allowSendBack,
        public bool $allowDocumentRequests,
    ) {}

    public static function fromModel(WorkflowStage $stage): self
    {
        return new self(
            id: $stage->id,
            name: $stage->name,
            displayOrder: $stage->display_order,
            skipBelowAmount: $stage->skip_below_amount === null ? null : (string) $stage->skip_below_amount,
            parallelGroupId: $stage->parallel_group_id,
            roleIds: array_values($stage->roles->map(fn(Role $role): int => $role->id)->all()),
            fallbackRoleIds: array_values($stage->fallbackRoles->map(fn(Role $role): int => $role->id)->all()),
            scopeToDepartment: (bool) $stage->scope_to_department,
            scopeToBranch: (bool) $stage->scope_to_branch,
            allowSendBack: (bool) $stage->allow_send_back,
            allowDocumentRequests: (bool) $stage->allow_document_requests,
        );
    }
}

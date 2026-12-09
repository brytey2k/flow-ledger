<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use Spatie\LaravelData\Data;

/**
 * Who may approve an active stage: the roles it draws on, how many users are eligible, and whether the viewer is one.
 */
final class WorkflowStageEligibilityData extends Data
{
    /**
     * @param bool $isFallback whether the stage fell back to its fallback roles
     * @param list<string> $roleNames the names of the roles the stage draws its approvers from (primary or fallback)
     * @param int $eligibleCount
     * @param bool $canCurrentUserAct
     */
    public function __construct(
        public bool $isFallback,
        public array $roleNames,
        public int $eligibleCount,
        public bool $canCurrentUserAct,
    ) {}
}

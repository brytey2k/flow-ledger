<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use Spatie\LaravelData\Data;

/**
 * A role added to one request's blocked stage as a recovery fallback, which the main workflow still lacks.
 */
final class WorkflowRecoveryRoleData extends Data
{
    public function __construct(
        public int $id,
        public string $name,
    ) {}
}

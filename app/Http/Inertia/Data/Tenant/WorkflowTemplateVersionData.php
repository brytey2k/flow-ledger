<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Models\Tenant\WorkflowTemplate;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;

/**
 * One version of a workflow template in its version history.
 */
final class WorkflowTemplateVersionData extends Data
{
    public function __construct(
        public int $id,
        public int $version,
        public bool $isDraft,
        public bool $isCurrent,
        /** How many requests ever ran through this version. */
        public int $instancesCount,
        /** How many requests are running through this version now. */
        public int $activeInstancesCount,
        public CarbonImmutable|null $createdAt,
    ) {}

    public static function fromModel(WorkflowTemplate $template): self
    {
        $instancesCount = $template->getAttribute('instances_count');
        $activeInstancesCount = $template->getAttribute('active_instances_count');

        return new self(
            id: $template->id,
            version: (int) $template->version,
            isDraft: $template->isDraft(),
            isCurrent: (bool) $template->is_current,
            instancesCount: is_numeric($instancesCount) ? (int) $instancesCount : 0,
            activeInstancesCount: is_numeric($activeInstancesCount) ? (int) $activeInstancesCount : 0,
            createdAt: $template->created_at?->toImmutable(),
        );
    }
}

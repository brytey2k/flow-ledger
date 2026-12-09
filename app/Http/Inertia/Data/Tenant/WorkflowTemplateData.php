<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Models\Tenant\Branch;
use App\Models\Tenant\WorkflowTemplate;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;

/**
 * A version of a workflow template, as the workflow template pages show it.
 */
final class WorkflowTemplateData extends Data
{
    public function __construct(
        public int $id,
        public string $name,
        /** advance, expense or retirement */
        public string $type,
        /** The branch the template is for; null for the master template every other branch uses. */
        public string|null $branchName,
        public int $version,
        /** Whether this is the unpublished draft of the next version. */
        public bool $isDraft,
        /** Whether this is the published version new requests use. */
        public bool $isCurrent,
        /** How many stages the template has; null where the page does not show it. */
        public int|null $stagesCount,
        public CarbonImmutable|null $createdAt,
    ) {}

    public static function fromModel(WorkflowTemplate $template): self
    {
        /** @var Branch|null $branch */
        $branch = $template->branch;
        $stagesCount = $template->getAttribute('stages_count');

        return new self(
            id: $template->id,
            name: $template->name,
            type: $template->type,
            branchName: $branch?->name,
            version: (int) $template->version,
            isDraft: $template->isDraft(),
            isCurrent: (bool) $template->is_current,
            stagesCount: is_numeric($stagesCount) ? (int) $stagesCount : null,
            createdAt: $template->created_at?->toImmutable(),
        );
    }
}

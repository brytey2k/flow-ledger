<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Inertia\Data\OptionData;
use App\Http\Inertia\Data\Tenant\WorkflowParallelGroupData;
use App\Http\Inertia\Data\Tenant\WorkflowStageData;
use App\Http\Inertia\Data\Tenant\WorkflowTemplateAbilities;
use App\Http\Inertia\Data\Tenant\WorkflowTemplateCreateProps;
use App\Http\Inertia\Data\Tenant\WorkflowTemplateData;
use App\Http\Inertia\Data\Tenant\WorkflowTemplateEditProps;
use App\Http\Inertia\Data\Tenant\WorkflowTemplateFiltersData;
use App\Http\Inertia\Data\Tenant\WorkflowTemplateShowProps;
use App\Http\Inertia\Data\Tenant\WorkflowTemplatesIndexProps;
use App\Http\Inertia\Data\Tenant\WorkflowTemplateVersionData;
use App\Http\Inertia\Data\Tenant\WorkflowTemplateVersionsProps;
use App\Http\Requests\IndexFilterRequest;
use App\Http\Requests\Tenant\WorkflowTemplateStoreRequest;
use App\Http\Requests\Tenant\WorkflowTemplateUpdateRequest;
use App\Models\Tenant\Branch;
use App\Models\Tenant\User;
use App\Models\Tenant\WorkflowStage;
use App\Models\Tenant\WorkflowTemplate;
use App\Repositories\BranchRepository;
use App\Repositories\WorkflowTemplateRepository;
use App\Services\WorkflowTemplateVersioningService;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class WorkflowTemplatesController extends Controller
{
    public function __construct(
        private readonly WorkflowTemplateRepository $repository,
        private readonly BranchRepository $branches,
        private readonly WorkflowTemplateVersioningService $versioning,
    ) {}

    public function versions(WorkflowTemplate $workflowTemplate): Response
    {
        $versions = $this->repository->allVersionsForFamily($workflowTemplate->template_group_id);

        return Inertia::render('Tenant/WorkflowTemplates/Versions', new WorkflowTemplateVersionsProps(
            template: WorkflowTemplateData::fromModel($workflowTemplate),
            versions: array_values($versions->map(WorkflowTemplateVersionData::fromModel(...))->all()),
        ));
    }

    public function index(IndexFilterRequest $request, #[CurrentUser] User $user): Response
    {
        $filters = $request->filters();
        $templates = $this->repository->allWithStageCount($filters);

        return Inertia::render('Tenant/WorkflowTemplates/Index', new WorkflowTemplatesIndexProps(
            templates: array_values($templates->map(WorkflowTemplateData::fromModel(...))->all()),
            branches: $this->branchOptions(),
            filters: new WorkflowTemplateFiltersData(
                query: $filters['q'] ?? null,
                type: $filters['type'] ?? null,
                branchId: isset($filters['branch_id']) ? (int) $filters['branch_id'] : null,
            ),
            can: WorkflowTemplateAbilities::for($user),
        ));
    }

    public function create(): Response
    {
        return Inertia::render('Tenant/WorkflowTemplates/Create', new WorkflowTemplateCreateProps(
            branches: $this->branchOptions(),
        ));
    }

    public function store(WorkflowTemplateStoreRequest $request): RedirectResponse
    {
        $dto = $request->toDto();
        $template = WorkflowTemplate::create([
            'name' => $dto->name,
            'type' => $dto->type,
            'branch_id' => $dto->branchId,
        ]);

        return redirect()->route('workflow-templates.show', $template)
            ->with('success', __('flash.workflows.template_created'));
    }

    public function show(WorkflowTemplate $workflowTemplate, #[CurrentUser] User $user): Response
    {
        $workflowTemplate->load(['branch', 'stages.roles', 'stages.fallbackRoles', 'stages.parallelGroup', 'parallelGroups']);
        $workflowTemplate->setAttribute('stages_count', $workflowTemplate->stages->count());

        return Inertia::render('Tenant/WorkflowTemplates/Show', new WorkflowTemplateShowProps(
            template: WorkflowTemplateData::fromModel($workflowTemplate),
            parallelGroups: array_values($workflowTemplate->parallelGroups->map(WorkflowParallelGroupData::fromModel(...))->all()),
            stages: array_values($workflowTemplate->stages
                ->sortBy(fn(WorkflowStage $stage): int => $stage->display_order)
                ->map(WorkflowStageData::fromModel(...))
                ->all()),
            can: WorkflowTemplateAbilities::for($user),
        ));
    }

    public function edit(WorkflowTemplate $workflowTemplate, #[CurrentUser] User $user): Response
    {
        $workflowTemplate->load('branch');

        return Inertia::render('Tenant/WorkflowTemplates/Edit', new WorkflowTemplateEditProps(
            template: WorkflowTemplateData::fromModel($workflowTemplate),
            can: WorkflowTemplateAbilities::for($user),
        ));
    }

    public function update(WorkflowTemplateUpdateRequest $request, WorkflowTemplate $workflowTemplate): RedirectResponse
    {
        // Name is cosmetic: always edited in place, regardless of active instances, and never versioned.
        $dto = $request->toDto();
        $workflowTemplate->update(['name' => $dto->name]);

        return redirect()->route('workflow-templates.show', $workflowTemplate)
            ->with('success', __('flash.workflows.template_updated'));
    }

    public function publish(WorkflowTemplate $workflowTemplate): RedirectResponse
    {
        abort_unless($workflowTemplate->isDraft(), 422, 'Only a draft version can be published.');

        $this->versioning->publish($workflowTemplate);

        return redirect()->route('workflow-templates.show', $workflowTemplate)
            ->with('success', __('flash.workflows.template_published'));
    }

    public function discardDraft(WorkflowTemplate $workflowTemplate): RedirectResponse
    {
        abort_unless($workflowTemplate->isDraft(), 422, 'Only a draft version can be discarded.');

        $published = WorkflowTemplate::where('template_group_id', $workflowTemplate->template_group_id)
            ->where('is_current', true)
            ->firstOrFail();

        $this->versioning->discard($workflowTemplate);

        return redirect()->route('workflow-templates.show', $published)
            ->with('success', __('flash.workflows.draft_discarded'));
    }

    public function destroy(WorkflowTemplate $workflowTemplate): RedirectResponse
    {
        $family = WorkflowTemplate::where('template_group_id', $workflowTemplate->template_group_id)->get();

        if ($family->contains(fn(WorkflowTemplate $version): bool => $version->hasActiveInstances())) {
            return redirect()->route('workflow-templates.show', $workflowTemplate)
                ->with('error', __('flash.workflows.template_locked'));
        }

        if ($family->contains(fn(WorkflowTemplate $version): bool => $version->instances()->exists())) {
            return redirect()->route('workflow-templates.show', $workflowTemplate)
                ->with('error', __('flash.workflows.template_has_history'));
        }

        foreach ($family as $version) {
            $version->delete();
        }

        return redirect()->route('workflow-templates.index')
            ->with('success', __('flash.workflows.template_deleted'));
    }

    /**
     * Every branch, by name, for the branch select and filter.
     *
     * @return list<OptionData>
     */
    private function branchOptions(): array
    {
        return array_values($this->branches->allOrderedByName()
            ->map(fn(Branch $branch): OptionData => new OptionData(value: (string) $branch->id, label: $branch->name))
            ->all());
    }
}

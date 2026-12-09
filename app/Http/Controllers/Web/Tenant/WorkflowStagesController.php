<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Tenant;

use App\DTOs\Tenant\WorkflowStageDto;
use App\Http\Controllers\Controller;
use App\Http\Inertia\Data\OptionData;
use App\Http\Inertia\Data\Tenant\WorkflowStageCreateProps;
use App\Http\Inertia\Data\Tenant\WorkflowStageEditProps;
use App\Http\Inertia\Data\Tenant\WorkflowStageFormData;
use App\Http\Inertia\Data\Tenant\WorkflowStageGroupOptionData;
use App\Http\Inertia\Data\Tenant\WorkflowTemplateData;
use App\Http\Requests\Tenant\WorkflowStageStoreRequest;
use App\Http\Requests\Tenant\WorkflowStageUpdateRequest;
use App\Models\Role;
use App\Models\Tenant\WorkflowParallelGroup;
use App\Models\Tenant\WorkflowStage;
use App\Models\Tenant\WorkflowTemplate;
use App\Repositories\RoleRepository;
use App\Services\WorkflowStageService;
use App\Services\WorkflowTemplateVersioningService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class WorkflowStagesController extends Controller
{
    public function __construct(
        private readonly WorkflowStageService $service,
        private readonly RoleRepository $roleRepository,
        private readonly WorkflowTemplateVersioningService $versioning,
    ) {}

    public function create(WorkflowTemplate $workflowTemplate): Response
    {
        return Inertia::render('Tenant/WorkflowStages/Create', new WorkflowStageCreateProps(
            template: WorkflowTemplateData::fromModel($workflowTemplate),
            roles: $this->roleOptions(),
            parallelGroups: $this->parallelGroupOptions($workflowTemplate),
        ));
    }

    public function store(WorkflowStageStoreRequest $request, WorkflowTemplate $workflowTemplate): RedirectResponse
    {
        $dto = $request->toDto();
        $this->assertParallelGroupBelongsToTemplate($dto, $workflowTemplate);

        if ($this->versioning->shouldFork($workflowTemplate, isStructuralChange: true)) {
            if (($draft = $this->versioning->draftFor($workflowTemplate)) !== null) {
                return redirect()->route('workflow-templates.show', $draft)
                    ->with('warning', __('flash.workflows.draft_in_progress'));
            }

            $fork = $this->versioning->forkDraft($workflowTemplate);
            $workflowTemplate = $fork->newTemplate;
            $dto = $this->remapParallelGroupId($dto, $fork->groupIdMap);
        }

        $this->service->create($workflowTemplate, $dto);

        return redirect()->route('workflow-templates.show', $workflowTemplate)
            ->with('success', __('flash.workflows.stage_added'));
    }

    public function edit(WorkflowTemplate $workflowTemplate, WorkflowStage $workflowStage): Response
    {
        $this->assertStageBelongsToTemplate($workflowStage, $workflowTemplate);

        $workflowStage->load(['roles', 'fallbackRoles']);

        return Inertia::render('Tenant/WorkflowStages/Edit', new WorkflowStageEditProps(
            template: WorkflowTemplateData::fromModel($workflowTemplate),
            stage: WorkflowStageFormData::fromModel($workflowStage),
            roles: $this->roleOptions(),
            parallelGroups: $this->parallelGroupOptions($workflowTemplate),
        ));
    }

    public function update(WorkflowStageUpdateRequest $request, WorkflowTemplate $workflowTemplate, WorkflowStage $workflowStage): RedirectResponse
    {
        $this->assertStageBelongsToTemplate($workflowStage, $workflowTemplate);

        $dto = $request->toDto();
        $this->assertParallelGroupBelongsToTemplate($dto, $workflowTemplate);

        if ($this->versioning->shouldFork($workflowTemplate, isStructuralChange: true)) {
            if (($draft = $this->versioning->draftFor($workflowTemplate)) !== null) {
                return redirect()->route('workflow-templates.show', $draft)
                    ->with('warning', __('flash.workflows.draft_in_progress'));
            }

            $fork = $this->versioning->forkDraft($workflowTemplate);
            $workflowTemplate = $fork->newTemplate;
            $workflowStage = WorkflowStage::findOrFail($fork->stageIdMap[$workflowStage->id]);
            $dto = $this->remapParallelGroupId($dto, $fork->groupIdMap);
        }

        $this->service->update($workflowStage, $dto);

        return redirect()->route('workflow-templates.show', $workflowTemplate)
            ->with('success', __('flash.workflows.stage_updated'));
    }

    public function destroy(WorkflowTemplate $workflowTemplate, WorkflowStage $workflowStage): RedirectResponse
    {
        $this->assertStageBelongsToTemplate($workflowStage, $workflowTemplate);

        if ($this->versioning->shouldFork($workflowTemplate, isStructuralChange: true)) {
            if (($draft = $this->versioning->draftFor($workflowTemplate)) !== null) {
                return redirect()->route('workflow-templates.show', $draft)
                    ->with('warning', __('flash.workflows.draft_in_progress'));
            }

            $fork = $this->versioning->forkDraft($workflowTemplate);
            $workflowTemplate = $fork->newTemplate;
            $workflowStage = WorkflowStage::findOrFail($fork->stageIdMap[$workflowStage->id]);
        }

        $workflowStage->delete();

        return redirect()->route('workflow-templates.show', $workflowTemplate)
            ->with('success', __('flash.workflows.stage_deleted'));
    }

    /** The fork-on-edit protection looks at the template in the URL, so the stage must really belong to it. */
    private function assertStageBelongsToTemplate(WorkflowStage $workflowStage, WorkflowTemplate $workflowTemplate): void
    {
        abort_unless($workflowStage->workflow_template_id === $workflowTemplate->id, 404);
    }

    private function assertParallelGroupBelongsToTemplate(WorkflowStageDto $dto, WorkflowTemplate $workflowTemplate): void
    {
        if ($dto->parallelGroupId === null) {
            return;
        }

        abort_unless(
            WorkflowParallelGroup::query()->whereKey($dto->parallelGroupId)->where('workflow_template_id', $workflowTemplate->id)->exists(),
            404,
        );
    }

    /** @param array<int, int> $groupIdMap */
    private function remapParallelGroupId(WorkflowStageDto $dto, array $groupIdMap): WorkflowStageDto
    {
        if ($dto->parallelGroupId === null) {
            return $dto;
        }

        return new WorkflowStageDto(
            name: $dto->name,
            displayOrder: $dto->displayOrder,
            skipBelowAmount: $dto->skipBelowAmount,
            parallelGroupId: $groupIdMap[$dto->parallelGroupId] ?? null,
            roleIds: $dto->roleIds,
            fallbackRoleIds: $dto->fallbackRoleIds,
            scopeToDepartment: $dto->scopeToDepartment,
            scopeToBranch: $dto->scopeToBranch,
            allowSendBack: $dto->allowSendBack,
            allowDocumentRequests: $dto->allowDocumentRequests,
        );
    }

    /**
     * Every role, by name, for the stage's approver and fallback roles.
     *
     * @return list<OptionData>
     */
    private function roleOptions(): array
    {
        return array_values($this->roleRepository->allOrderedByName()
            ->map(fn(Role $role): OptionData => new OptionData(value: (string) $role->id, label: $role->name))
            ->all());
    }

    /**
     * The template's parallel groups, by name, each with the stages already in it, so the stage form can warn before
     * a save moves the group's other stages to a new display order.
     *
     * @param WorkflowTemplate $workflowTemplate
     *
     * @return list<WorkflowStageGroupOptionData>
     */
    private function parallelGroupOptions(WorkflowTemplate $workflowTemplate): array
    {
        return array_values($workflowTemplate->parallelGroups()
            ->with('stages')
            ->orderBy('name')
            ->get()
            ->map(WorkflowStageGroupOptionData::fromModel(...))
            ->all());
    }
}

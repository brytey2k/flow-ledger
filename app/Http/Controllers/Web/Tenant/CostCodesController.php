<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Inertia\Data\OptionData;
use App\Http\Inertia\Data\Tenant\CostCodeAbilities;
use App\Http\Inertia\Data\Tenant\CostCodeCreateProps;
use App\Http\Inertia\Data\Tenant\CostCodeData;
use App\Http\Inertia\Data\Tenant\CostCodeEditProps;
use App\Http\Inertia\Data\Tenant\CostCodesIndexProps;
use App\Http\Requests\IndexFilterRequest;
use App\Http\Requests\Tenant\CostCodeImportRequest;
use App\Http\Requests\Tenant\CostCodeStoreRequest;
use App\Http\Requests\Tenant\CostCodeUpdateRequest;
use App\Models\Tenant\CostCode;
use App\Models\Tenant\Department;
use App\Models\Tenant\User;
use App\Repositories\CostCodeRepository;
use App\Repositories\DepartmentRepository;
use App\Services\CostCodeImportService;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CostCodesController extends Controller
{
    public function __construct(
        private readonly CostCodeRepository $repository,
        private readonly DepartmentRepository $departmentRepository,
        private readonly CostCodeImportService $importService,
    ) {}

    public function index(IndexFilterRequest $request, #[CurrentUser] User $user): Response
    {
        $filters = $request->filters();
        $costCodes = $this->repository->allWithDepartment($filters);

        return Inertia::render('Tenant/CostCodes/Index', new CostCodesIndexProps(
            costCodes: array_values($costCodes->map(CostCodeData::fromModel(...))->all()),
            departments: $this->departmentOptions(),
            query: $filters['q'] ?? null,
            departmentId: isset($filters['department_id']) ? (int) $filters['department_id'] : null,
            can: CostCodeAbilities::for($user),
        ));
    }

    public function create(): Response
    {
        return Inertia::render('Tenant/CostCodes/Create', new CostCodeCreateProps(
            departments: $this->departmentOptions(),
        ));
    }

    public function importForm(): Response
    {
        return Inertia::render('Tenant/CostCodes/Import');
    }

    public function downloadImportTemplate(): StreamedResponse
    {
        return $this->importService->downloadTemplate($this->departmentRepository->allOrderedByName());
    }

    public function store(CostCodeStoreRequest $request): RedirectResponse
    {
        $dto = $request->toDto();
        CostCode::create([
            'code' => $dto->code,
            'name' => $dto->name,
            'department_id' => $dto->departmentId,
        ]);

        return redirect()->route('cost-codes.index')->with('success', __('flash.cost_codes.created'));
    }

    public function import(CostCodeImportRequest $request): RedirectResponse
    {
        $importedCount = $this->importService->import($request->file('file'));

        return redirect()->route('cost-codes.index')
            ->with('success', trans_choice('flash.cost_codes.imported', $importedCount, ['count' => $importedCount]));
    }

    public function edit(CostCode $costCode, #[CurrentUser] User $user): Response
    {
        return Inertia::render('Tenant/CostCodes/Edit', new CostCodeEditProps(
            costCode: CostCodeData::fromModel($costCode),
            departments: $this->departmentOptions(),
            can: CostCodeAbilities::for($user),
        ));
    }

    public function update(CostCodeUpdateRequest $request, CostCode $costCode): RedirectResponse
    {
        $dto = $request->toDto();
        $costCode->update([
            'code' => $dto->code,
            'name' => $dto->name,
            'department_id' => $dto->departmentId,
        ]);

        return redirect()->route('cost-codes.index')->with('success', __('flash.cost_codes.updated'));
    }

    public function destroy(CostCode $costCode): RedirectResponse
    {
        $costCode->delete();

        return redirect()->route('cost-codes.index')->with('success', __('flash.cost_codes.deleted'));
    }

    /**
     * The departments a cost code can belong to, by name, as select choices.
     *
     * @return list<OptionData>
     */
    private function departmentOptions(): array
    {
        return array_values($this->departmentRepository->allOrderedByName()
            ->map(static fn(Department $department): OptionData => new OptionData((string) $department->id, $department->name))
            ->all());
    }
}

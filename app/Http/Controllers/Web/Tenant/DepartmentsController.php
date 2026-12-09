<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Inertia\Data\Tenant\DepartmentAbilities;
use App\Http\Inertia\Data\Tenant\DepartmentData;
use App\Http\Inertia\Data\Tenant\DepartmentEditProps;
use App\Http\Inertia\Data\Tenant\DepartmentsIndexProps;
use App\Http\Requests\IndexFilterRequest;
use App\Http\Requests\Tenant\DepartmentImportRequest;
use App\Http\Requests\Tenant\DepartmentStoreRequest;
use App\Http\Requests\Tenant\DepartmentUpdateRequest;
use App\Models\Tenant\Department;
use App\Models\Tenant\User;
use App\Repositories\DepartmentRepository;
use App\Services\DepartmentImportService;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Response;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DepartmentsController extends Controller
{
    public function __construct(
        private readonly DepartmentRepository $repository,
        private readonly DepartmentImportService $importService,
    ) {}

    public function index(IndexFilterRequest $request, #[CurrentUser] User $user): InertiaResponse
    {
        $filters = $request->filters();
        $departments = $this->repository->allOrderedByName($filters);

        return Inertia::render('Tenant/Departments/Index', new DepartmentsIndexProps(
            departments: array_values($departments->map(DepartmentData::fromModel(...))->all()),
            query: $filters['q'] ?? null,
            can: DepartmentAbilities::for($user),
        ));
    }

    public function create(): InertiaResponse
    {
        return Inertia::render('Tenant/Departments/Create');
    }

    public function importForm(): InertiaResponse
    {
        return Inertia::render('Tenant/Departments/Import');
    }

    public function downloadImportTemplate(): StreamedResponse
    {
        return Response::streamDownload(function (): void {
            $output = fopen('php://output', 'wb');
            assert($output !== false);

            fputcsv($output, ['name']);
            fputcsv($output, ['Finance']);
            fputcsv($output, ['Human Resources']);
            fputcsv($output, ['Operations']);

            fclose($output);
        }, 'departments-sample.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function store(DepartmentStoreRequest $request): RedirectResponse
    {
        $dto = $request->toDto();
        Department::create(['name' => $dto->name]);

        return redirect()->route('departments.index')->with('success', __('flash.departments.created'));
    }

    public function edit(Department $department, #[CurrentUser] User $user): InertiaResponse
    {
        return Inertia::render('Tenant/Departments/Edit', new DepartmentEditProps(
            department: DepartmentData::fromModel($department),
            can: DepartmentAbilities::for($user),
        ));
    }

    public function update(DepartmentUpdateRequest $request, Department $department): RedirectResponse
    {
        $dto = $request->toDto();
        $department->update(['name' => $dto->name]);

        return redirect()->route('departments.index')->with('success', __('flash.departments.updated'));
    }

    public function import(DepartmentImportRequest $request): RedirectResponse
    {
        $importedCount = $this->importService->import($request->file('file'));

        return redirect()->route('departments.index')
            ->with('success', trans_choice('flash.departments.imported', $importedCount, ['count' => $importedCount]));
    }

    public function destroy(Department $department): RedirectResponse
    {
        $department->delete();

        return redirect()->route('departments.index')->with('success', __('flash.departments.deleted'));
    }
}

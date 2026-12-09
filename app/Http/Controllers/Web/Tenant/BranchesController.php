<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Tenant;

use App\Exceptions\BranchCurrencyLockedException;
use App\Http\Controllers\Controller;
use App\Http\Inertia\Data\OptionData;
use App\Http\Inertia\Data\Tenant\BranchAbilities;
use App\Http\Inertia\Data\Tenant\BranchCreateProps;
use App\Http\Inertia\Data\Tenant\BranchData;
use App\Http\Inertia\Data\Tenant\BranchEditProps;
use App\Http\Inertia\Data\Tenant\BranchesIndexProps;
use App\Http\Inertia\Data\Tenant\BranchFormOptions;
use App\Http\Requests\IndexFilterRequest;
use App\Http\Requests\Tenant\BranchStoreRequest;
use App\Http\Requests\Tenant\BranchUpdateRequest;
use App\Models\Tenant\Branch;
use App\Models\Tenant\Level;
use App\Models\Tenant\User;
use App\Repositories\BranchRepository;
use App\Repositories\CurrencyRepository;
use App\Repositories\LevelRepository;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class BranchesController extends Controller
{
    public function __construct(
        private readonly BranchRepository $repository,
        private readonly LevelRepository $levelRepository,
        private readonly CurrencyRepository $currencyRepository,
    ) {}

    public function index(IndexFilterRequest $request, #[CurrentUser] User $user): Response
    {
        $filters = $request->filters();
        $branches = $this->repository->allWithRelations($filters)->loadCount('children');
        $levels = $this->levelRepository->allOrderedByPosition();

        return Inertia::render('Tenant/Branches/Index', new BranchesIndexProps(
            branches: array_values($branches->map(BranchData::fromModel(...))->all()),
            levels: array_values($levels->map(static fn(Level $level): OptionData => new OptionData((string) $level->id, $level->name))->all()),
            query: $filters['q'] ?? null,
            levelId: isset($filters['level_id']) ? (int) $filters['level_id'] : null,
            can: BranchAbilities::for($user),
        ));
    }

    public function create(): Response
    {
        return Inertia::render('Tenant/Branches/Create', new BranchCreateProps(
            options: $this->formOptions($this->repository->allOrderedByName()),
        ));
    }

    public function store(BranchStoreRequest $request): RedirectResponse
    {
        $dto = $request->toDto();

        $branch = new Branch([
            'name' => $dto->name,
            'code' => $dto->code,
            'level_id' => $dto->levelId,
            'currency_id' => $dto->currencyId,
        ]);

        if ($dto->parentId !== null) {
            $parent = $this->repository->findOrFail($dto->parentId);
            $parent->addChild($branch);
        } else {
            $maxPosition = Branch::whereNull('parent_id')->max('position');
            $branch->position = (is_int($maxPosition) ? $maxPosition : -1) + 1;
            $branch->save();
        }

        activity()
            ->performedOn($branch)
            ->causedBy($request->user())
            ->event('branch.created')
            ->withProperties(['name' => $branch->name, 'code' => $branch->code])
            ->log('Branch created');

        return redirect()->route('branches.index')->with('success', __('flash.branches.created'));
    }

    public function edit(Branch $branch, #[CurrentUser] User $user): Response
    {
        return Inertia::render('Tenant/Branches/Edit', new BranchEditProps(
            branch: BranchData::fromModel($branch),
            options: $this->formOptions($this->repository->allExcept($branch->id)),
            descendantsCount: $branch->descendants()->count(),
            currencyLocked: $branch->cashbook()->exists(),
            can: BranchAbilities::for($user),
        ));
    }

    public function update(BranchUpdateRequest $request, Branch $branch): RedirectResponse
    {
        $dto = $request->toDto();

        try {
            DB::transaction(function () use (&$branch, $dto): void {
                // Re-fetch under a row lock so this can't race with a concurrent
                // cashbook creation (see CashbookService::getOrCreateForBranch()),
                // which takes the same lock before deciding what currency to use.
                $branch = Branch::whereKey($branch->id)->lockForUpdate()->firstOrFail();

                if ($dto->currencyId !== $branch->currency_id && $branch->cashbook()->exists()) {
                    throw new BranchCurrencyLockedException();
                }

                $branch->fill([
                    'name' => $dto->name,
                    'code' => $dto->code,
                    'level_id' => $dto->levelId,
                    'currency_id' => $dto->currencyId,
                ]);

                if ($dto->parentId !== (int) $branch->parent_id) {
                    if ($dto->parentId !== null) {
                        $parent = $this->repository->findOrFail($dto->parentId);
                        $branch->moveTo(0, $parent);
                    } else {
                        $branch->makeRoot(0);
                    }
                } else {
                    $branch->save();
                }
            });
        } catch (BranchCurrencyLockedException) {
            return back()->withErrors(['currency_id' => __('validation.branch_currency_locked')])->withInput();
        }

        activity()
            ->performedOn($branch)
            ->causedBy($request->user())
            ->event('branch.updated')
            ->withProperties(['name' => $branch->name, 'code' => $branch->code])
            ->log('Branch updated');

        return redirect()->route('branches.index')->with('success', __('flash.branches.updated'));
    }

    public function destroy(Branch $branch): RedirectResponse
    {
        if ($branch->staff()->exists()) {
            return back()->with('error', __('flash.branches.delete_blocked_staff'));
        }

        if ($branch->descendants()->exists()) {
            return back()->with('error', __('flash.branches.delete_blocked_children'));
        }

        activity()
            ->performedOn($branch)
            ->causedBy(auth()->user())
            ->event('branch.deleted')
            ->withProperties(['name' => $branch->name, 'code' => $branch->code])
            ->log('Branch deleted');

        $branch->delete();

        return redirect()->route('branches.index')->with('success', __('flash.branches.deleted'));
    }

    /**
     * The branch form's choices: the levels, the currencies, and the branches it can sit under.
     *
     * @param Collection<int, Branch> $parents
     */
    private function formOptions(Collection $parents): BranchFormOptions
    {
        return BranchFormOptions::fromModels(
            $this->levelRepository->allOrderedByPosition(),
            $this->currencyRepository->allOrderedByShortName(),
            $parents->load('level'),
        );
    }
}

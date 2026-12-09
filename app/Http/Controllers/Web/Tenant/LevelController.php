<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Inertia\Data\Tenant\LevelAbilities;
use App\Http\Inertia\Data\Tenant\LevelCreateProps;
use App\Http\Inertia\Data\Tenant\LevelData;
use App\Http\Inertia\Data\Tenant\LevelEditProps;
use App\Http\Inertia\Data\Tenant\LevelsIndexProps;
use App\Http\Requests\IndexFilterRequest;
use App\Http\Requests\Tenant\LevelStoreRequest;
use App\Http\Requests\Tenant\LevelUpdateRequest;
use App\Models\Tenant\Level;
use App\Models\Tenant\User;
use App\Repositories\LevelRepository;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class LevelController extends Controller
{
    public function __construct(
        private readonly LevelRepository $repository,
    ) {}

    public function index(IndexFilterRequest $request, #[CurrentUser] User $user): Response
    {
        $filters = $request->filters();
        $levels = $this->repository->allOrderedByPosition($filters);

        return Inertia::render('Tenant/Levels/Index', new LevelsIndexProps(
            levels: array_values($levels->map(LevelData::fromModel(...))->all()),
            query: $filters['q'] ?? null,
            can: LevelAbilities::for($user),
        ));
    }

    public function create(): Response
    {
        return Inertia::render('Tenant/Levels/Create', new LevelCreateProps(
            nextPosition: $this->repository->nextPosition(),
        ));
    }

    public function store(LevelStoreRequest $request): RedirectResponse
    {
        $dto = $request->toDto();
        Level::create(['name' => $dto->name, 'position' => $dto->position]);

        return redirect()->route('levels.index')->with('success', __('flash.levels.created'));
    }

    public function edit(Level $level, #[CurrentUser] User $user): Response
    {
        return Inertia::render('Tenant/Levels/Edit', new LevelEditProps(
            level: LevelData::fromModel($level),
            can: LevelAbilities::for($user),
        ));
    }

    public function update(LevelUpdateRequest $request, Level $level): RedirectResponse
    {
        $dto = $request->toDto();
        $level->update(['name' => $dto->name, 'position' => $dto->position]);

        return redirect()->route('levels.index')->with('success', __('flash.levels.updated'));
    }

    public function destroy(Level $level): RedirectResponse
    {
        if ($level->branches()->exists()) {
            return back()->with('error', __('flash.levels.delete_blocked_branches'));
        }

        $level->delete();

        return redirect()->route('levels.index')->with('success', __('flash.levels.deleted'));
    }
}

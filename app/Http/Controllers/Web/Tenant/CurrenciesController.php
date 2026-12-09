<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Inertia\Data\Tenant\CurrenciesIndexProps;
use App\Http\Inertia\Data\Tenant\CurrencyAbilities;
use App\Http\Inertia\Data\Tenant\CurrencyData;
use App\Http\Inertia\Data\Tenant\CurrencyEditProps;
use App\Http\Requests\IndexFilterRequest;
use App\Http\Requests\Tenant\CurrencyStoreRequest;
use App\Http\Requests\Tenant\CurrencyUpdateRequest;
use App\Models\Tenant\Currency;
use App\Models\Tenant\User;
use App\Repositories\CurrencyRepository;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class CurrenciesController extends Controller
{
    public function __construct(
        private readonly CurrencyRepository $repository,
    ) {}

    public function index(IndexFilterRequest $request, #[CurrentUser] User $user): Response
    {
        $filters = $request->filters();
        $currencies = $this->repository->allOrderedByShortName($filters);

        return Inertia::render('Tenant/Currencies/Index', new CurrenciesIndexProps(
            currencies: array_values($currencies->map(CurrencyData::fromModel(...))->all()),
            query: $filters['q'] ?? null,
            can: CurrencyAbilities::for($user),
        ));
    }

    public function create(): Response
    {
        return Inertia::render('Tenant/Currencies/Create');
    }

    public function store(CurrencyStoreRequest $request): RedirectResponse
    {
        $dto = $request->toDto();

        Currency::create([
            'name' => $dto->name,
            'short_name' => $dto->shortName,
            'symbol' => $dto->symbol,
        ]);

        return redirect()
            ->route('currencies.index')
            ->with('success', __('flash.currencies.created'));
    }

    public function edit(Currency $currency, #[CurrentUser] User $user): Response
    {
        return Inertia::render('Tenant/Currencies/Edit', new CurrencyEditProps(
            currency: CurrencyData::fromModel($currency),
            can: CurrencyAbilities::for($user),
        ));
    }

    public function update(CurrencyUpdateRequest $request, Currency $currency): RedirectResponse
    {
        $dto = $request->toDto();

        $currency->update([
            'name' => $dto->name,
            'short_name' => $dto->shortName,
            'symbol' => $dto->symbol,
        ]);

        return redirect()
            ->route('currencies.index')
            ->with('success', __('flash.currencies.updated'));
    }

    public function destroy(Currency $currency): RedirectResponse
    {
        $currency->delete();

        return redirect()
            ->route('currencies.index')
            ->with('success', __('flash.currencies.deleted'));
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Inertia\Data\Tenant\CurrencyData;
use App\Http\Inertia\Data\Tenant\CurrencyDenominationCreateProps;
use App\Http\Inertia\Data\Tenant\CurrencyDenominationData;
use App\Http\Inertia\Data\Tenant\CurrencyDenominationEditProps;
use App\Http\Inertia\Data\Tenant\CurrencyDenominationsIndexProps;
use App\Http\Requests\IndexFilterRequest;
use App\Http\Requests\Tenant\CurrencyDenominationStoreRequest;
use App\Http\Requests\Tenant\CurrencyDenominationUpdateRequest;
use App\Models\Tenant\Currency;
use App\Models\Tenant\CurrencyDenomination;
use App\Repositories\CurrencyDenominationRepository;
use App\Services\CurrencyDenominationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CurrencyDenominationsController extends Controller
{
    public function __construct(
        private readonly CurrencyDenominationRepository $repository,
        private readonly CurrencyDenominationService $service,
    ) {}

    public function index(IndexFilterRequest $request, Currency $currency): Response
    {
        $filters = $request->filters();
        $denominations = $this->repository->allForCurrency($currency, $filters);

        return Inertia::render('Tenant/Currencies/Denominations/Index', new CurrencyDenominationsIndexProps(
            currency: CurrencyData::fromModel($currency),
            denominations: array_values($denominations->map(CurrencyDenominationData::fromModel(...))->all()),
            query: $filters['q'] ?? null,
            type: $filters['type'] ?? null,
            types: CurrencyDenominationData::typeOptions(),
        ));
    }

    public function create(Currency $currency): Response
    {
        return Inertia::render('Tenant/Currencies/Denominations/Create', new CurrencyDenominationCreateProps(
            currency: CurrencyData::fromModel($currency),
            types: CurrencyDenominationData::typeOptions(),
        ));
    }

    public function store(CurrencyDenominationStoreRequest $request, Currency $currency): RedirectResponse
    {
        /** @var \App\Models\Tenant\User $user */
        $user = $request->user();

        $this->service->store($request->toDto(), $user);

        return redirect()
            ->route('currency.denominations.index', $currency)
            ->with('success', __('flash.denomination.created'));
    }

    public function edit(Currency $currency, CurrencyDenomination $denomination): Response
    {
        return Inertia::render('Tenant/Currencies/Denominations/Edit', new CurrencyDenominationEditProps(
            currency: CurrencyData::fromModel($currency),
            denomination: CurrencyDenominationData::fromModel($denomination),
            types: CurrencyDenominationData::typeOptions(),
        ));
    }

    public function update(CurrencyDenominationUpdateRequest $request, Currency $currency, CurrencyDenomination $denomination): RedirectResponse
    {
        /** @var \App\Models\Tenant\User $user */
        $user = $request->user();

        $this->service->update($denomination, $request->toDto(), $user);

        return redirect()
            ->route('currency.denominations.index', $currency)
            ->with('success', __('flash.denomination.updated'));
    }

    public function destroy(Request $request, Currency $currency, CurrencyDenomination $denomination): RedirectResponse
    {
        /** @var \App\Models\Tenant\User $user */
        $user = $request->user();

        try {
            $this->service->delete($denomination, $user);
        } catch (\LogicException $e) {
            return redirect()
                ->route('currency.denominations.index', $currency)
                ->with('error', __('flash.denomination.in_use'));
        }

        return redirect()
            ->route('currency.denominations.index', $currency)
            ->with('success', __('flash.denomination.deleted'));
    }
}

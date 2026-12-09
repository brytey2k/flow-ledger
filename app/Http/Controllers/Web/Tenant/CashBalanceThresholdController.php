<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Inertia\Data\OptionData;
use App\Http\Inertia\Data\Tenant\CashBalanceBranchData;
use App\Http\Inertia\Data\Tenant\CashBalanceSummaryData;
use App\Http\Inertia\Data\Tenant\CashBalanceThresholdsIndexProps;
use App\Http\Requests\Tenant\CashBalanceThresholdStoreRequest;
use App\Http\Requests\Tenant\CashBalanceThresholdUpdateRequest;
use App\Models\Tenant\Branch;
use App\Models\Tenant\CashBalanceThreshold;
use App\Models\Tenant\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CashBalanceThresholdController extends Controller
{
    public function index(): Response
    {
        $branches = Branch::with(['cashbook', 'currency'])
            ->orderBy('position')
            ->orderBy('id')
            ->get();
        $thresholdsByBranch = CashBalanceThreshold::query()
            ->orderBy('branch_id')
            ->orderBy('id')
            ->get()
            ->keyBy('branch_id');
        $users = User::query()->orderBy('first_name')->orderBy('last_name')->orderBy('id')->get();

        return Inertia::render('Tenant/CashBalanceThresholds/Index', new CashBalanceThresholdsIndexProps(
            summary: new CashBalanceSummaryData(
                configured: $thresholdsByBranch->count(),
                totalBranches: $branches->count(),
                active: $thresholdsByBranch->where('is_active', true)->count(),
                withCashbook: $branches->filter(static fn(Branch $branch): bool => $branch->cashbook !== null)->count(),
                pending: max($branches->count() - $thresholdsByBranch->count(), 0),
            ),
            branches: array_values($branches->map(
                static fn(Branch $branch): CashBalanceBranchData => CashBalanceBranchData::fromModel($branch, $thresholdsByBranch->get($branch->id)),
            )->all()),
            users: array_values($users->map(
                static fn(User $user): OptionData => new OptionData(value: (string) $user->id, label: "{$user->first_name} {$user->last_name}"),
            )->all()),
        ));
    }

    public function searchUsers(Request $request): JsonResponse
    {
        $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
        ]);

        $q = $request->string('q')->toString();

        $users = User::query()
            ->when($q !== '', fn($query) => $query->where(
                fn($sub) => $sub
                    ->where('first_name', 'like', "%{$q}%")
                    ->orWhere('last_name', 'like', "%{$q}%"),
            ))
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->limit(20)
            ->get()
            ->map(fn($user) => [
                'id' => $user->id,
                'text' => $user->first_name . ' ' . $user->last_name,
            ])
            ->all();

        return response()->json($users);
    }

    public function store(CashBalanceThresholdStoreRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        CashBalanceThreshold::updateOrCreate(
            ['branch_id' => $validated['branch_id']],
            [
                'threshold_amount' => $validated['threshold_amount'],
                'notification_user_ids' => $validated['notification_user_ids'] ?? [],
                'cooldown_minutes' => $validated['cooldown_minutes'],
                'is_active' => $validated['is_active'] ?? true,
            ],
        );

        return redirect()->route('cash-balance-thresholds.index')
            ->with('success', __('flash.cash_balance.threshold_saved'));
    }

    public function update(CashBalanceThresholdUpdateRequest $request, CashBalanceThreshold $threshold): RedirectResponse
    {
        $validated = $request->validated();

        $threshold->update([
            'threshold_amount' => $validated['threshold_amount'],
            'notification_user_ids' => $validated['notification_user_ids'] ?? [],
            'cooldown_minutes' => $validated['cooldown_minutes'],
            'is_active' => $validated['is_active'] ?? true,
        ]);

        return redirect()->route('cash-balance-thresholds.index')
            ->with('success', __('flash.cash_balance.threshold_updated'));
    }

    public function destroy(CashBalanceThreshold $threshold): RedirectResponse
    {
        $threshold->delete();

        return redirect()->route('cash-balance-thresholds.index')
            ->with('success', __('flash.cash_balance.threshold_deleted'));
    }
}

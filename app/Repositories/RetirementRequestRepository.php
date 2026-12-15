<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Tenant\RetirementRequest;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class RetirementRequestRepository
{
    public function countByStaffAndStatus(int|null $staffId, string $status): int
    {
        if ($staffId === null) {
            return 0;
        }

        return RetirementRequest::query()
            ->where('status', $status)
            ->whereHas('paymentRequest', fn(EloquentBuilder $query) => $query->where('staff_id', $staffId))
            ->count();
    }

    /**
     * @param array<int, int> $branchIds
     * @param int $perPage
     * @param array{q?: string, status?: string} $filters
     *
     * @return LengthAwarePaginator<int, RetirementRequest>
     */
    public function paginated(array $branchIds, int $perPage = 20, array $filters = []): LengthAwarePaginator
    {
        $search = $filters['q'] ?? null;
        $status = $filters['status'] ?? null;

        return RetirementRequest::with(['paymentRequest.staff', 'paymentRequest.currency'])
            ->whereHas('paymentRequest', fn($q) => $q->whereIn('branch_id', $branchIds))
            ->when($search, fn($query) => $query->where(
                fn($query) => $query
                    ->when(ctype_digit($search), fn($query) => $query->orWhere('id', (int) $search)
                        ->orWhere('payment_request_id', (int) $search))
                    ->orWhereHas('paymentRequest.staff', fn($query) => $query->where('first_name', 'ilike', "%{$search}%")
                        ->orWhere('last_name', 'ilike', "%{$search}%")),
            ))
            ->when($status, fn($query) => $query->where('status', $status))
            ->orderBy('created_at', 'desc')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function findWithDetails(int|string $id): RetirementRequest
    {
        return RetirementRequest::with([
            'paymentRequest.staff',
            'paymentRequest.branch',
            'paymentRequest.currency',
            'items.costCode',
            'attachments.user',
            'activeWorkflowInstance.instanceStages.stage.roles',
            'activeWorkflowInstance.instanceStages.stage.fallbackRoles',
            'activeWorkflowInstance.instanceStages.recoveryRoles',
            'activeWorkflowInstance.unresolvedDocumentRequests.attachments.user',
            'activeWorkflowInstance.unresolvedDocumentRequests.openingStage.stage',
            'activeWorkflowInstance.unresolvedDocumentRequests.referrals.reviewer',
            'activities.causer',
            'comments.user',
        ])->findOrFail($id);
    }

    /**
     * @param array<int, int> $allowedBranchIds
     * @param string|null $dateFrom
     * @param string|null $dateTo
     *
     * @return EloquentCollection<int, RetirementRequest>
     */
    public function retirementStatuses(array $allowedBranchIds, string|null $dateFrom = null, string|null $dateTo = null): EloquentCollection
    {
        return RetirementRequest::whereHas('paymentRequest', fn(EloquentBuilder $query) => $query->whereIn('branch_id', $allowedBranchIds))
            ->when($dateFrom !== null && $dateTo !== null, fn($q) => $q->whereDate('created_at', '>=', $dateFrom)->whereDate('created_at', '<=', $dateTo))
            ->select('status', DB::raw('COUNT(*) as count, SUM(total_amount_expended) as total'))
            ->groupBy('status')
            ->orderBy('status')
            ->get();
    }

    /**
     * @param array<int, int> $allowedBranchIds
     * @param string $dateFrom
     * @param string $dateTo
     * @param int|string|null $branchId
     *
     * @return Collection<int, \stdClass>
     */
    public function varianceRows(
        array $allowedBranchIds,
        string $dateFrom,
        string $dateTo,
        int|string|null $branchId,
    ): Collection {
        return DB::table('retirement_requests')
            ->join('payment_requests', 'retirement_requests.payment_request_id', '=', 'payment_requests.id')
            ->join('staff', 'payment_requests.staff_id', '=', 'staff.id')
            ->join('branches', 'payment_requests.branch_id', '=', 'branches.id')
            ->join('currencies', 'payment_requests.currency_id', '=', 'currencies.id')
            ->whereIn('payment_requests.branch_id', $allowedBranchIds)
            ->whereIn('retirement_requests.status', ['approved', 'settled'])
            ->whereDate('retirement_requests.approved_at', '>=', $dateFrom)
            ->whereDate('retirement_requests.approved_at', '<=', $dateTo)
            ->whereNull('retirement_requests.deleted_at')
            ->when($branchId, fn(QueryBuilder $q) => $q->where('payment_requests.branch_id', $branchId))
            ->select([
                'retirement_requests.id',
                'payment_requests.id as payment_request_id',
                'payment_requests.total_amount as disbursed_amount',
                'retirement_requests.total_amount_expended',
                'retirement_requests.difference_amount',
                'retirement_requests.difference_type',
                'retirement_requests.approved_at',
                DB::raw("CONCAT(staff.first_name, ' ', staff.last_name) as staff_name"),
                'branches.name as branch_name',
                'currencies.short_name as currency_code',
            ])
            ->orderByDesc('retirement_requests.approved_at')
            ->get();
    }

    /** @return EloquentCollection<int, RetirementRequest> the person's own, newest first */
    public function latestOfStaff(int $staffId, int $limit): EloquentCollection
    {
        return RetirementRequest::query()
            ->whereHas('paymentRequest', fn(EloquentBuilder $query) => $query->where('staff_id', $staffId))
            ->latest()
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    public function findOfStaff(int $id, int $staffId): RetirementRequest|null
    {
        return RetirementRequest::query()
            ->with(['paymentRequest.currency', 'activeWorkflowInstance.instanceStages.stage'])
            ->whereHas('paymentRequest', fn(EloquentBuilder $query) => $query->where('staff_id', $staffId))
            ->find($id);
    }
}

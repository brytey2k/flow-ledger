<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\EaziHr;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\EaziHr\EaziHrKeptOutRequest;
use App\Http\Requests\Api\EaziHr\EaziHrStaffListRequest;
use App\Models\Tenant\Branch;
use App\Models\Tenant\Department;
use App\Models\Tenant\Position;
use App\Models\Tenant\Staff;
use App\Services\EaziHr\EaziHrStaffSyncService;
use Illuminate\Http\JsonResponse;

/**
 * Flow Ledger's staff as Eazi HR reads them for its import and nightly check, and the switch that keeps one out of the
 * import (Eazi HR's docs/integrations/sibling-apps.md, section 3).
 */
class EaziHrStaffListController extends Controller
{
    public const PER_PAGE = 200;

    public function __construct(private readonly EaziHrStaffSyncService $sync) {}

    /** `GET /api/v1/integrations/eazi-hr/employees`: every staff member, removed ones included, by local id. */
    public function index(EaziHrStaffListRequest $request): JsonResponse
    {
        $this->sync->ensureConnected();

        $page = Staff::withTrashed()->orderBy('id')->cursorPaginate(self::PER_PAGE);
        $names = $this->names();

        return response()->json([
            'data' => array_map(fn(Staff $staff): array => $this->listed($staff, $names), $page->items()),
            'next_cursor' => $page->nextCursor()?->encode(),
        ]);
    }

    /** `PUT /api/v1/integrations/eazi-hr/employees/local/{localId}/kept-out`. */
    public function keptOut(EaziHrKeptOutRequest $request, int $localId): JsonResponse
    {
        return response()->json(['data' => $this->listed($this->sync->keepOut($localId, $request->keptOut()), $this->names())]);
    }

    /**
     * Department, position and branch names by id, removed ones included, so a staff member in one still shows it.
     *
     * @return array{departments: array<int, string>, positions: array<int, string>, branches: array<int, string>}
     */
    private function names(): array
    {
        /** @var array<int, string> $departments */
        $departments = Department::withTrashed()->pluck('name', 'id')->all();
        /** @var array<int, string> $positions */
        $positions = Position::withTrashed()->pluck('name', 'id')->all();
        /** @var array<int, string> $branches */
        $branches = Branch::withTrashed()->pluck('name', 'id')->all();

        return ['departments' => $departments, 'positions' => $positions, 'branches' => $branches];
    }

    /**
     * A staff member as the list shows them. Flow Ledger keeps no staff number or employment dates, so those are null.
     *
     * @param Staff $staff
     * @param array{departments: array<int, string>, positions: array<int, string>, branches: array<int, string>} $names
     *
     * @return array<string, mixed>
     */
    private function listed(Staff $staff, array $names): array
    {
        return [
            'local_id' => (string) $staff->id,
            'eazi_hr_id' => $staff->eazi_hr_id,
            'eazi_hr_version' => $staff->eazi_hr_version,
            'kept_out' => $staff->eazi_hr_kept_out,
            'staff_number' => null,
            'first_name' => $staff->first_name,
            'last_name' => $staff->last_name,
            'email' => $staff->email,
            'phone' => $staff->phone,
            'department' => $names['departments'][$staff->department_id] ?? null,
            'position' => $names['positions'][$staff->position_id] ?? null,
            'branch' => $staff->branch_id === null ? null : $names['branches'][$staff->branch_id] ?? null,
            'hired_on' => null,
            'terminated_on' => null,
            'status' => $staff->employment_status->value,
            'removed' => $staff->trashed(),
            'updated_at' => $staff->updated_at?->toIso8601String(),
        ];
    }
}

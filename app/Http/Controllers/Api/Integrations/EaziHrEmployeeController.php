<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Integrations;

use App\Exceptions\EaziHrConflictException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\EaziHrEmployeeRequest;
use App\Models\Tenant\Staff;
use App\Services\EaziHrEmployeeSyncService;
use Illuminate\Http\JsonResponse;

/**
 * `PUT /api/v1/integrations/eazi-hr/employees/{external_id}`: eazi-hr creates or updates a staff member.
 */
class EaziHrEmployeeController extends Controller
{
    public function __invoke(EaziHrEmployeeRequest $request, EaziHrEmployeeSyncService $sync): JsonResponse
    {
        $clientId = $request->attributes->get('eazi_hr_client_id');

        try {
            $result = $sync->upsert($request->toDto(), is_string($clientId) ? $clientId : null);
        } catch (EaziHrConflictException $conflict) {
            return response()->json(['message' => $conflict->getMessage(), 'code' => $conflict->errorCode], 409);
        }

        return response()->json(['data' => $this->present($result['staff']), 'applied' => $result['applied']]);
    }

    /** @return array<string, mixed> */
    private function present(Staff $staff): array
    {
        $staff->loadMissing(['department', 'position', 'branch']);

        return [
            'external_id' => $staff->eazi_hr_id,
            'version' => $staff->eazi_hr_version,
            'staff_id' => $staff->id,
            'staff_number' => $staff->staff_number,
            'first_name' => $staff->first_name,
            'last_name' => $staff->last_name,
            'email' => $staff->email,
            'phone' => $staff->phone,
            'department' => $staff->department?->name,
            'position' => $staff->position?->name,
            'branch' => $staff->branch?->name,
            'hired_on' => $staff->hired_on?->toDateString(),
            'terminated_on' => $staff->terminated_on?->toDateString(),
            'status' => $staff->status->value,
            'has_login' => $staff->user_id !== null,
        ];
    }
}

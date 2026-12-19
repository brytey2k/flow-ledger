<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\EaziHr;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\EaziHr\EaziHrEmployeeRequest;
use App\Models\Tenant\Staff;
use App\Services\EaziHr\EaziHrStaffSyncService;
use Illuminate\Http\JsonResponse;

/** `PUT /api/v1/integrations/eazi-hr/employees/{externalId}`: a staff record from Eazi HR. */
class EaziHrEmployeeController extends Controller
{
    public function __construct(private readonly EaziHrStaffSyncService $sync) {}

    public function __invoke(EaziHrEmployeeRequest $request, string $externalId): JsonResponse
    {
        ['staff' => $staff, 'applied' => $applied] = $this->sync->upsert($externalId, $request->record());

        return response()->json(['data' => $this->state($staff), 'applied' => $applied]);
    }

    /** @return array<string, mixed> */
    private function state(Staff $staff): array
    {
        $staff->loadMissing(['department', 'position', 'branch']);

        return [
            'external_id' => $staff->eazi_hr_id,
            'local_id' => (string) $staff->id,
            'version' => $staff->eazi_hr_version,
            'first_name' => $staff->first_name,
            'last_name' => $staff->last_name,
            'email' => $staff->email,
            'phone' => $staff->phone,
            'department' => $staff->department?->name,
            'position' => $staff->position?->name,
            'branch' => $staff->branch?->name,
            'status' => $staff->employment_status->value,
        ];
    }
}

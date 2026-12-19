<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\EaziHr;

use App\Enums\Tenant\EaziHrSyncState;
use App\Http\Controllers\Controller;
use App\Services\EaziHr\EaziHrConnection;
use App\Services\SettingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** `GET` and `PUT /api/v1/integrations/eazi-hr/state`: the link's state, which Eazi HR sets (its contract, section 2). */
class EaziHrSyncStateController extends Controller
{
    public function __construct(
        private readonly EaziHrConnection $connection,
        private readonly SettingsService $settings,
    ) {}

    public function show(): JsonResponse
    {
        $sync = $this->settings->getEaziHrStaffSync();

        return $this->answer($sync['state'], $sync['changed_at']);
    }

    public function update(Request $request): JsonResponse
    {
        $request->validate(['state' => ['required', Rule::enum(EaziHrSyncState::class)]]);

        ['state' => $state, 'changed_at' => $changedAt] = $this->connection->moveTo($request->enum('state', EaziHrSyncState::class) ?? EaziHrSyncState::Off);

        return $this->answer($state, $changedAt);
    }

    private function answer(EaziHrSyncState $state, string|null $changedAt): JsonResponse
    {
        return response()->json(['data' => ['state' => $state->value, 'changed_at' => $changedAt]]);
    }
}

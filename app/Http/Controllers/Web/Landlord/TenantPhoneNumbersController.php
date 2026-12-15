<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Landlord;

use App\Http\Controllers\Controller;
use App\Http\Inertia\Data\Landlord\LandlordTenantData;
use App\Http\Inertia\Data\Landlord\PhoneNumberProblemData;
use App\Http\Inertia\Data\Landlord\TenantPhoneNumbersProps;
use App\Http\Requests\Landlord\TenantPhoneNumbersRequest;
use App\Models\Landlord\User as LandlordUser;
use App\Models\Tenant;
use App\Services\AuditLogRecorder;
use App\Services\TenantPhoneNumberService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class TenantPhoneNumbersController extends Controller
{
    public function index(Tenant $tenant, TenantPhoneNumberService $phoneNumbers): Response
    {
        return Inertia::render('Landlord/Tenants/PhoneNumbers', new TenantPhoneNumbersProps(
            tenant: LandlordTenantData::fromModel($tenant),
            problems: array_map(PhoneNumberProblemData::fromArray(...), $phoneNumbers->problems($tenant)),
        ));
    }

    public function update(TenantPhoneNumbersRequest $request, Tenant $tenant, TenantPhoneNumberService $phoneNumbers, AuditLogRecorder $audit): RedirectResponse
    {
        $user = Auth::guard('landlord')->user();
        $actor = $user instanceof LandlordUser ? $user->email : 'system administrator';
        $fixes = $request->fixes();

        // The numbers themselves stay out of the central audit log; the tenant's own activity log has them.
        $result = $audit->record(
            $tenant->tenantId(),
            'correct-phone-numbers',
            ['staff_ids' => array_column($fixes, 'staff_id')],
            fn(): array => $phoneNumbers->apply($tenant, $fixes, $actor),
        );

        $response = back();

        if ($result['numbers_changed'] > 0) {
            $response->with('success', trans_choice('flash.tenants.phone_numbers_changed', $result['numbers_changed']));
        }

        if ($result['numbers_skipped'] > 0) {
            $response->with('error', trans_choice('flash.tenants.phone_numbers_skipped', $result['numbers_skipped']));
        }

        return $response;
    }
}

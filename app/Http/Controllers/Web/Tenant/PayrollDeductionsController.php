<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\PayrollDeductionStoreRequest;
use App\Models\Tenant\PaymentRequest;
use App\Models\Tenant\User;
use App\Services\BranchScopeService;
use App\Services\PayrollDeductionService;
use Illuminate\Http\RedirectResponse;

/**
 * "Recover through payroll" on an advance still unretired after its due day: asks eazi-hr to deduct it from the staff
 * member's pay.
 */
class PayrollDeductionsController extends Controller
{
    public function __construct(
        private readonly PayrollDeductionService $deductions,
        private readonly BranchScopeService $branchScope,
    ) {}

    public function store(PayrollDeductionStoreRequest $request, PaymentRequest $paymentRequest): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless(in_array($paymentRequest->branch_id, $this->branchScope->allowedBranchIds($user), true), 403);

        $this->deductions->request($paymentRequest, $user, $request->amount(), $request->integer('installments'), $request->reason());

        return redirect()->route('payment-requests.show', $paymentRequest)->with('success', __('eazi_hr.deductions.requested'));
    }
}

<?php

declare(strict_types=1);

namespace App\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Someone tried to add staff here while the organisation hires in Eazi HR. */
class StaffHiredInEaziHrException extends Exception
{
    public function __construct()
    {
        parent::__construct(__('eazi_hr.errors.hire_in_eazi_hr'));
    }

    public function render(Request $request): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $this->getMessage()], 409);
        }

        return redirect()->route('staff.index')->with('error', $this->getMessage());
    }
}

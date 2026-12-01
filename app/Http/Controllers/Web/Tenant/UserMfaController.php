<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\TwoStepRequirementRequest;
use App\Models\Tenant\User;
use App\Services\MfaService;
use App\Services\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * A workspace administrator's controls over two-step verification: require it of everyone, and reset it for someone
 * who has lost both their phone and their recovery codes. Both need the "manage user permissions" permission (route
 * middleware), as either one changes how well every account is protected.
 */
class UserMfaController extends Controller
{
    public function __construct(
        private readonly MfaService $mfa,
        private readonly SettingsService $settings,
    ) {}

    public function requirement(TwoStepRequirementRequest $request): RedirectResponse
    {
        $required = $request->boolean('require_two_step');
        // SettingsService records the change in the activity log.
        $this->settings->setRequiresTwoStep($required);

        return back()->with('success', __($required ? 'two_step.users.now_required' : 'two_step.users.no_longer_required'));
    }

    public function reset(Request $request, User $user): RedirectResponse
    {
        // A sys-admin acting as a user must not be able to strip someone's second step.
        abort_if((bool) $request->session()->get('impersonated', false), 403, __('two_step.users.no_reset_while_impersonating'));
        abort_if($user->is($request->user()), 403, __('two_step.users.no_reset_own'));

        $admin = $request->user();
        assert($admin instanceof User);

        $name = $user->name;

        if (! $user->hasMfaEnabled()) {
            return back()->with('error', __('two_step.users.not_on', ['name' => $name]));
        }

        $this->mfa->disable($user, $admin);

        return back()->with('success', __('two_step.users.reset_done', ['name' => $name]));
    }
}

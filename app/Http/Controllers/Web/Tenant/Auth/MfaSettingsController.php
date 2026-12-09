<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Tenant\Auth;

use App\Http\Controllers\Web\Auth\MfaSettingsController as BaseMfaSettingsController;
use App\Models\Landlord\User as LandlordUser;
use App\Models\Tenant\User;
use App\Services\MfaService;
use App\Services\SettingsService;
use Illuminate\Http\Request;

class MfaSettingsController extends BaseMfaSettingsController
{
    public function __construct(MfaService $mfa, private readonly SettingsService $settings)
    {
        parent::__construct($mfa);
    }

    protected function user(Request $request): User
    {
        $user = $request->user();
        assert($user instanceof User);

        return $user;
    }

    protected function routes(): string
    {
        return 'mfa';
    }

    protected function settingsPage(): string
    {
        return 'Tenant/Account/TwoStep';
    }

    protected function codesPage(): string
    {
        return 'Tenant/Account/RecoveryCodes';
    }

    /** A workspace that requires two-step verification does not let its users turn it off. */
    protected function mayDisable(LandlordUser|User $user): bool
    {
        return ! $this->settings->requiresTwoStep();
    }

    protected function home(): string
    {
        return route('dashboard');
    }
}

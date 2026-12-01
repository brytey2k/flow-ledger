<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Landlord\Auth;

use App\Http\Controllers\Web\Auth\MfaSettingsController as BaseMfaSettingsController;
use App\Models\Landlord\User;
use App\Models\Tenant\User as TenantUser;
use Illuminate\Http\Request;

class MfaSettingsController extends BaseMfaSettingsController
{
    protected function user(Request $request): User
    {
        $user = $request->user('landlord');
        assert($user instanceof User);

        return $user;
    }

    protected function routes(): string
    {
        return 'landlord.mfa';
    }

    protected function settingsView(): string
    {
        return 'landlord.account.mfa';
    }

    protected function codesView(): string
    {
        return 'landlord.account.mfa-recovery-codes';
    }

    /** Required of every sys-admin outside local development. */
    protected function mayDisable(TenantUser|User $user): bool
    {
        return ! config()->boolean('mfa.landlord_required');
    }

    protected function home(): string
    {
        return route('landlord.tenants.index');
    }
}

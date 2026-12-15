<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Tenant;

use App\Enums\PhoneAccountStatus;
use App\Http\Controllers\Controller;
use App\Http\Inertia\Data\Tenant\UssdAccountProps;
use App\Http\Inertia\Data\Tenant\UssdCodeData;
use App\Http\Requests\Tenant\UssdPinRequest;
use App\Models\Landlord\PhoneAccount;
use App\Models\Tenant;
use App\Models\Tenant\User;
use App\Services\PhoneAccountService;
use App\Services\UssdChannelService;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** The signed-in person's own USSD access: set a PIN, get the code that activates their phone, or turn it off. */
class UssdAccountController extends Controller
{
    /** Session key of the activation code, encrypted, so refreshing the page still shows it. */
    private const string CODE_KEY = 'ussd_activation_code';

    public function __construct(
        private readonly PhoneAccountService $accounts,
        private readonly UssdChannelService $channels,
    ) {}

    public function show(Request $request, #[CurrentUser] User $user): Response
    {
        $tenant = $this->authorizeAccess($request);
        $account = $this->accounts->accountOf($user);
        $status = $this->accounts->status($account);

        return Inertia::render('Tenant/Account/Ussd', new UssdAccountProps(
            status: $status->value,
            problem: $this->accounts->setupProblem($user)?->message(),
            phone: $user->staffProfile?->phone,
            codes: array_values($this->channels->dialableBy($tenant)->map(UssdCodeData::fromModel(...))->all()),
            activationCode: $status === PhoneAccountStatus::Pending ? $this->activationCode($request, $account) : null,
            activationExpiresAt: $status === PhoneAccountStatus::Pending ? $account?->activation_expires_at?->toIso8601String() : null,
        ));
    }

    public function store(UssdPinRequest $request, #[CurrentUser] User $user): RedirectResponse
    {
        $this->authorizeAccess($request);
        $problem = $this->accounts->setupProblem($user);

        if ($problem !== null) {
            throw ValidationException::withMessages(['pin' => $problem->message()]);
        }

        $request->session()->put(self::CODE_KEY, Crypt::encryptString($this->accounts->startActivation($user, $request->pin())));

        return redirect()->route('ussd.show');
    }

    public function destroy(Request $request, #[CurrentUser] User $user): RedirectResponse
    {
        $this->authorizeAccess($request);
        $this->accounts->turnOff($user);
        $request->session()->forget(self::CODE_KEY);

        return redirect()->route('ussd.show')->with('success', __('ussd.turned_off'));
    }

    /**
     * Only while USSD is turned on for the tenant, and never for a sys-admin acting as the user, who would then know
     * their PIN.
     *
     * @param Request $request
     */
    private function authorizeAccess(Request $request): Tenant
    {
        $tenant = tenant();
        assert($tenant instanceof Tenant);

        abort_unless($this->channels->isOffered($tenant), 404);
        abort_if((bool) $request->session()->get('impersonated', false), 403, __('ussd.not_while_impersonating'));

        return $tenant;
    }

    /** The code this session asked for, unless a newer one was made elsewhere since. */
    private function activationCode(Request $request, PhoneAccount|null $account): string|null
    {
        $stored = $request->session()->get(self::CODE_KEY);

        if (! is_string($stored) || $account?->activation_code === null) {
            return null;
        }

        try {
            $code = Crypt::decryptString($stored);
        } catch (DecryptException) {
            return null;
        }

        return Hash::check($code, $account->activation_code) ? $code : null;
    }
}

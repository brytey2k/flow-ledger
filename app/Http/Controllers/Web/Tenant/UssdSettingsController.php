<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Inertia\Data\Tenant\UssdCodeData;
use App\Http\Inertia\Data\Tenant\UssdSettingsProps;
use App\Http\Inertia\Data\UssdCallbackData;
use App\Http\Inertia\Data\UssdChannelData;
use App\Http\Requests\Tenant\UssdSettingsRequest;
use App\Http\Requests\UssdCodeRequest;
use App\Models\Landlord\UssdChannel;
use App\Models\Tenant;
use App\Models\Tenant\User;
use App\Services\SettingsService;
use App\Services\UssdChannelService;
use App\Services\UssdUsageService;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** The organisation's own USSD codes, the most one advance may be for, and how much the codes are used. */
class UssdSettingsController extends Controller
{
    public function __construct(
        private readonly UssdChannelService $channels,
        private readonly SettingsService $settings,
    ) {}

    public function edit(Request $request, UssdUsageService $usage): Response
    {
        $tenant = $this->tenant();
        $own = $this->channels->ownedBy($tenant);

        return Inertia::render('Tenant/Ussd/Settings', new UssdSettingsProps(
            codes: array_values($own->map(UssdChannelData::fromModel(...))->all()),
            sharedCodes: array_values($this->channels->dialableBy($tenant)
                ->filter(fn(UssdChannel $channel): bool => $channel->isShared())
                ->map(UssdCodeData::fromModel(...))
                ->all()),
            callback: UssdCallbackData::fromSession($request),
            defaultIps: $this->channels->defaultIps(),
            maximumAmount: $this->settings->getUssdMaximumAmount(),
            usage: $usage->ofTenantCodes($own),
            ownCodesIncluded: $this->channels->mayOwnCodesBeUsed($tenant),
        ));
    }

    public function update(UssdSettingsRequest $request): RedirectResponse
    {
        $this->tenant();
        $this->settings->setUssdMaximumAmount($request->maximumAmount());

        return redirect()->route('ussd-settings.edit')->with('success', __('ussd.settings.saved'));
    }

    public function storeCode(UssdCodeRequest $request, #[CurrentUser] User $user): RedirectResponse
    {
        $tenant = $this->tenant();
        abort_unless($this->channels->mayOwnCodesBeUsed($tenant), 403, __('ussd.codes.add_on_needed'));

        ['channel' => $channel, 'url' => $url] = $this->channels->create($tenant, $request->details());
        $this->log($user, $channel, 'ussd.code_added', 'USSD code added');
        UssdCallbackData::flash($request, $channel, $url);

        return redirect()->route('ussd-settings.edit')->with('success', __('ussd.codes.added'));
    }

    public function updateCode(UssdCodeRequest $request, UssdChannel $code, #[CurrentUser] User $user): RedirectResponse
    {
        $this->authorizeCode($code);
        $code->update($request->details());
        $this->log($user, $code, 'ussd.code_updated', 'USSD code updated');

        return redirect()->route('ussd-settings.edit')->with('success', __('ussd.codes.saved'));
    }

    public function replaceUrl(Request $request, UssdChannel $code, #[CurrentUser] User $user): RedirectResponse
    {
        $this->authorizeCode($code);
        UssdCallbackData::flash($request, $code, $this->channels->replaceUrl($code));
        $this->log($user, $code, 'ussd.code_url_replaced', 'USSD code callback URL replaced');

        return redirect()->route('ussd-settings.edit')->with('success', __('ussd.codes.url_replaced'));
    }

    /** Only while USSD is turned on for the tenant. */
    private function tenant(): Tenant
    {
        $tenant = tenant();
        assert($tenant instanceof Tenant);
        abort_unless($this->channels->isOffered($tenant), 404);

        return $tenant;
    }

    /** Another organisation's code, or a shared one, doesn't exist as far as this tenant can tell. */
    private function authorizeCode(UssdChannel $code): void
    {
        abort_unless($code->tenant_id === $this->tenant()->tenantId(), 404);
    }

    private function log(User $user, UssdChannel $channel, string $event, string $message): void
    {
        activity()
            ->causedBy($user)
            ->event($event)
            ->withProperties($channel->only('id', 'name', 'service_code', 'provider_user_id', 'allowed_ips', 'is_active'))
            ->log($message);
    }
}

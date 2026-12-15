<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Landlord;

use App\Http\Controllers\Controller;
use App\Http\Inertia\Data\Landlord\UssdCodesProps;
use App\Http\Inertia\Data\UssdCallbackData;
use App\Http\Inertia\Data\UssdChannelData;
use App\Http\Requests\UssdCodeRequest;
use App\Models\Landlord\UssdChannel;
use App\Services\AuditLogRecorder;
use App\Services\UssdChannelService;
use App\Services\UssdUsageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** The shared USSD codes, which Flow Ledger pays for. Tenants' own codes are theirs to manage. */
class UssdCodesController extends Controller
{
    public function __construct(
        private readonly UssdChannelService $channels,
        private readonly AuditLogRecorder $audit,
    ) {}

    public function index(Request $request, UssdUsageService $usage): Response
    {
        $shared = $this->channels->ownedBy(null);

        return Inertia::render('Landlord/UssdCodes/Index', new UssdCodesProps(
            codes: array_values($shared->map(UssdChannelData::fromModel(...))->all()),
            callback: UssdCallbackData::fromSession($request),
            defaultIps: $this->channels->defaultIps(),
            usage: $usage->ofSharedCodes($shared),
        ));
    }

    public function store(UssdCodeRequest $request): RedirectResponse
    {
        $details = $request->details();

        $this->audit->record(null, 'add-ussd-code', [...$details, 'is_active' => false], function () use ($request, $details): array {
            ['channel' => $channel, 'url' => $url] = $this->channels->create(null, $details);
            UssdCallbackData::flash($request, $channel, $url);

            return ['channel_id' => $channel->id];
        });

        return redirect()->route('landlord.ussd-codes.index')->with('success', __('ussd.codes.added'));
    }

    public function update(UssdCodeRequest $request, UssdChannel $code): RedirectResponse
    {
        abort_unless($code->isShared(), 404);
        $details = $request->details();

        $this->audit->record(null, 'update-ussd-code', ['channel_id' => $code->id, ...$details], function () use ($code, $details): array {
            $code->update($details);

            return ['channel_id' => $code->id];
        });

        return redirect()->route('landlord.ussd-codes.index')->with('success', __('ussd.codes.saved'));
    }

    public function replaceUrl(Request $request, UssdChannel $code): RedirectResponse
    {
        abort_unless($code->isShared(), 404);

        $this->audit->record(null, 'replace-ussd-code-url', ['channel_id' => $code->id], function () use ($request, $code): array {
            UssdCallbackData::flash($request, $code, $this->channels->replaceUrl($code));

            return ['channel_id' => $code->id];
        });

        return redirect()->route('landlord.ussd-codes.index')->with('success', __('ussd.codes.url_replaced'));
    }
}

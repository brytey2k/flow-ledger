<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\UssdProvider;
use App\Models\Landlord\UssdChannel;
use App\Models\Tenant;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Plays a phone on a developer's machine: sends what Arkesel would send and shows the replies. Each run gives the test
 * code a new callback URL and prints it, so the same code can be tried from Arkesel's own simulator.
 */
#[Signature('ussd:simulate {phone : The number dialling, such as +233244123456} {--tenant= : The organisation whose own code is dialled; a shared code if left out}')]
#[Description('Dial a test USSD code on this machine, without a provider')]
class SimulateUssd extends Command
{
    public const string SERVICE_CODE = '*000#';

    public function handle(): int
    {
        if (! app()->environment('local', 'testing')) {
            $this->error('This runs only on a developer\'s machine.');

            return self::FAILURE;
        }

        $tenantId = $this->option('tenant');
        if (is_string($tenantId) && ! Tenant::query()->whereKey($tenantId)->exists()) {
            $this->error("No organisation has the ID [{$tenantId}].");

            return self::FAILURE;
        }

        $phone = $this->argument('phone');
        $token = Str::random(64);
        $channel = UssdChannel::query()->updateOrCreate(['provider' => UssdProvider::Arkesel, 'service_code' => self::SERVICE_CODE], [
            'tenant_id' => is_string($tenantId) ? $tenantId : null,
            'name' => 'Local simulator',
            'provider_user_id' => 'USSD_SIMULATOR',
            'token_hash' => UssdChannel::hashToken($token),
            'is_active' => true,
        ]);

        $url = route('api.ussd.arkesel', $token);
        $this->line("Callback URL: {$url}");

        $call = [
            'sessionID' => (string) Str::uuid(),
            'userID' => $channel->provider_user_id,
            'newSession' => true,
            'msisdn' => ltrim(is_string($phone) ? $phone : '', '+'),
            'userData' => self::SERVICE_CODE,
            'network' => 'MTN',
        ];

        do {
            $response = Http::timeout(30)->post($url, $call);

            if (! $response->successful()) {
                $this->error("The app replied with HTTP {$response->status()}.");

                return self::FAILURE;
            }

            $this->newLine();
            $message = $response->json('message');
            $this->line(is_string($message) ? $message : '');

            if (! $response->json('continueSession')) {
                return self::SUCCESS;
            }

            $answer = $this->ask('Reply');
            $call = [...$call, 'newSession' => false, 'userData' => is_string($answer) ? $answer : ''];
        } while (true);
    }
}

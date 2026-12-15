<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data;

use App\Models\Landlord\UssdChannel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Spatie\LaravelData\Data;

/**
 * A code's new callback URL. It holds the code's secret, so it's shown once, on the page after the one that made it.
 */
final class UssdCallbackData extends Data
{
    private const string SESSION_KEY = 'ussd_callback';

    public function __construct(
        public string $name,
        public string $url,
    ) {}

    public static function flash(Request $request, UssdChannel $channel, #[\SensitiveParameter] string $url): void
    {
        $request->session()->flash(self::SESSION_KEY, ['name' => $channel->name, 'url' => Crypt::encryptString($url)]);
    }

    public static function fromSession(Request $request): self|null
    {
        /** @var array{name: string, url: string}|null $stored */
        $stored = $request->session()->get(self::SESSION_KEY);

        return $stored === null ? null : new self($stored['name'], Crypt::decryptString($stored['url']));
    }
}

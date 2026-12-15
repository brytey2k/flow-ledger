<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Enums\UssdProvider;
use App\Models\Landlord\UssdChannel;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/**
 * Finds the USSD code a provider's request is for by the secret token in the URL, before the request's contents are
 * read. Refuses unknown and inactive codes, another provider's codes, and addresses the code doesn't allow.
 */
class ResolveUssdChannel
{
    public const string ALIAS = 'ussd.channel';

    private const int CALLS_PER_MINUTE = 600;

    public function handle(Request $request, Closure $next, string $provider): Response
    {
        $token = $request->route('token');
        $channel = UssdChannel::query()
            ->where('token_hash', UssdChannel::hashToken(is_string($token) ? $token : ''))
            ->where('provider', UssdProvider::from($provider))
            ->where('is_active', true)
            ->first();

        abort_if($channel === null, Response::HTTP_NOT_FOUND);

        $ip = (string) $request->ip();
        if (! $channel->allowsIp($ip)) {
            $channel->update(['last_refused_ip' => $ip, 'last_refused_at' => now()]);
            abort(Response::HTTP_FORBIDDEN);
        }

        abort_if(RateLimiter::increment("ussd-channel:{$channel->id}") > self::CALLS_PER_MINUTE, Response::HTTP_TOO_MANY_REQUESTS);

        $request->attributes->set(UssdChannel::class, $channel);

        /** @var Response $response */
        $response = $next($request);

        return $response;
    }
}

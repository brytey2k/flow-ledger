<?php

declare(strict_types=1);

namespace App\Services\Ussd;

use App\Models\Landlord\UssdChannel;
use App\Models\Landlord\UssdSessionLog;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use SensitiveParameter;
use Throwable;

/**
 * Takes one call of a USSD session through the menu. Calls of one session run one at a time, and a session that has
 * ended repeats its last message, in case the provider sends a call again.
 */
class UssdSessionHandler
{
    private const int CALLS_PER_PHONE_PER_MINUTE = 60;

    private const int LOCK_SECONDS = 30;

    private const int WAIT_SECONDS = 5;

    public function __construct(private readonly UssdMenu $menu) {}

    public function handle(UssdChannel $channel, string $sessionId, string $phone, bool $isNew, #[SensitiveParameter] string $text): UssdReply
    {
        // Counted for each code: a tenant could fake calls from any number on its own code, and block it elsewhere.
        if (RateLimiter::increment("ussd-phone:{$channel->id}:" . hash('sha256', $phone)) > self::CALLS_PER_PHONE_PER_MINUTE) {
            return UssdReply::end(__('ussd.dial.too_many', locale: UssdMenu::LOCALE_BEFORE_PIN));
        }

        $key = UssdSession::keyFor($channel, $sessionId);

        try {
            /** @var UssdReply $reply */
            $reply = Cache::lock("{$key}:lock", self::LOCK_SECONDS)->block(
                self::WAIT_SECONDS,
                fn(): UssdReply => $this->advance($channel, $key, $phone, $isNew, $text),
            );

            return $reply;
        } catch (Throwable $e) {
            // The caller gets a sentence rather than the network's own error.
            report($e);

            return UssdReply::end(__('ussd.dial.error', locale: UssdMenu::LOCALE_BEFORE_PIN));
        }
    }

    private function advance(UssdChannel $channel, string $key, string $phone, bool $isNew, #[SensitiveParameter] string $text): UssdReply
    {
        $session = UssdSession::find($key);

        if ($session !== null && $session->phone !== $phone) {
            return $this->expired();
        }

        if ($session?->lastMessage !== null && ($session->isFinished || $isNew)) {
            return $session->isFinished ? UssdReply::end($session->lastMessage) : UssdReply::ask($session->lastMessage);
        }

        if ($session === null) {
            if (! $isNew) {
                return $this->expired();
            }

            $session = new UssdSession($key, $phone, logId: $this->startLog($channel)->id);
            $reply = $this->menu->start($channel, $session);
        } else {
            $reply = $this->menu->answer($channel, $session, $text);
        }

        $session->lastMessage = $reply->message;
        $session->isFinished = ! $reply->continues;
        $session->save();
        $this->updateLog($session, $reply);

        return $reply;
    }

    private function expired(): UssdReply
    {
        return UssdReply::end(__('ussd.dial.expired', locale: UssdMenu::LOCALE_BEFORE_PIN));
    }

    private function startLog(UssdChannel $channel): UssdSessionLog
    {
        return UssdSessionLog::query()->create([
            'ussd_channel_id' => $channel->id,
            'tenant_id' => $channel->tenant_id,
            'started_at' => now(),
            'last_activity_at' => now(),
        ]);
    }

    private function updateLog(UssdSession $session, UssdReply $reply): void
    {
        UssdSessionLog::query()->whereKey($session->logId)->update([
            'last_activity_at' => now(),
            'outcome' => $reply->outcome,
            ...($session->tenantId === null ? [] : ['tenant_id' => $session->tenantId]),
        ]);
    }
}

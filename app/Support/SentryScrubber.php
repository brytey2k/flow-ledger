<?php

declare(strict_types=1);

namespace App\Support;

use Sentry\Event;

/** Takes the secret token of a USSD callback URL out of what is sent to Sentry. */
class SentryScrubber
{
    public static function scrub(Event $event): Event
    {
        $event->setRequest(self::clean($event->getRequest()));

        foreach ($event->getContexts() as $name => $context) {
            $event->setContext((string) $name, self::clean($context));
        }

        return $event;
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    private static function clean(array $data): array
    {
        array_walk_recursive($data, static function (mixed &$value): void {
            if (is_string($value)) {
                $value = preg_replace('#(/api/ussd/[^/\s]+/)[^/?\s]+#', '$1[Filtered]', $value);
            }
        });

        return $data;
    }
}

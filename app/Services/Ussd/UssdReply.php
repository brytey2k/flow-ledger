<?php

declare(strict_types=1);

namespace App\Services\Ussd;

use App\Enums\UssdSessionOutcome;

/** What to show the caller, and whether they can answer. A reply with an outcome ends the session. */
final readonly class UssdReply
{
    private function __construct(
        public string $message,
        public bool $continues,
        public UssdSessionOutcome|null $outcome = null,
    ) {}

    public static function ask(string $message): self
    {
        return new self($message, true);
    }

    public static function end(string $message, UssdSessionOutcome $outcome = UssdSessionOutcome::Finished): self
    {
        return new self($message, false, $outcome);
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Inertia;

/**
 * When the session timeout warning shows: the session lasts the configured lifetime (at least a minute), and the
 * warning comes two minutes before it ends, or halfway through a session shorter than four minutes.
 */
final readonly class SessionTiming
{
    /** The shortest lifetime the warning works with, so there is always time to read it. */
    public const int MIN_LIFETIME_SECONDS = 60;

    /** The longest the warning shows before the session ends. */
    public const int MAX_WARN_SECONDS = 120;

    public function __construct(public int $lifetimeSeconds, public int $warnSeconds) {}

    /**
     * @param int $lifetimeMinutes `session.lifetime`
     */
    public static function fromLifetimeMinutes(int $lifetimeMinutes): self
    {
        $lifetimeSeconds = max(self::MIN_LIFETIME_SECONDS, $lifetimeMinutes * 60);

        return new self($lifetimeSeconds, min(self::MAX_WARN_SECONDS, intdiv($lifetimeSeconds, 2)));
    }
}

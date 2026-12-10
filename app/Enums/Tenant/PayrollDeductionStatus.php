<?php

declare(strict_types=1);

namespace App\Enums\Tenant;

/**
 * Where a payroll deduction request stands. `queued` until eazi-hr has acknowledged it, then eazi-hr's own status
 * (pending, accepted, recovering, and finally recovered or rejected). `failed` is a request eazi-hr refused to take.
 */
enum PayrollDeductionStatus: string
{
    case Queued = 'queued';
    case Pending = 'pending';
    case Accepted = 'accepted';
    case Recovering = 'recovering';
    case Recovered = 'recovered';
    case Rejected = 'rejected';
    case Failed = 'failed';

    /** Whether the request is still open: an advance may have only one open request at a time. */
    public function isOpen(): bool
    {
        return in_array($this, self::open(), true);
    }

    /** Whether eazi-hr has the request and its status is still worth reading back. */
    public function isPolled(): bool
    {
        return in_array($this, [self::Pending, self::Accepted, self::Recovering], true);
    }

    /** @return list<self> */
    public static function open(): array
    {
        return [self::Queued, self::Pending, self::Accepted, self::Recovering];
    }

    /** The statuses eazi-hr reports for a request it holds. */
    public static function fromEaziHr(mixed $status): self|null
    {
        $known = is_string($status) ? self::tryFrom($status) : null;

        return $known === null || $known === self::Queued || $known === self::Failed ? null : $known;
    }
}

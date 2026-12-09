<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Landlord;

use Spatie\LaravelData\Data;

/**
 * A failed queue job of a tenant.
 */
final class FailedJobData extends Data
{
    public function __construct(
        /** Which failed-jobs table it is in: the retry and discard routes take it. */
        public string $scope,
        public string $uuid,
        public string $queue,
        /** The job's class. */
        public string $job,
        /** The exception's first line. */
        public string $exception,
        /** When it failed, as stored. */
        public string $failedAt,
    ) {}

    /**
     * @param array{scope: string, uuid: string, queue: string, job: string, exception: string, failed_at: string} $job
     */
    public static function fromArray(array $job): self
    {
        return new self(
            scope: $job['scope'],
            uuid: $job['uuid'],
            queue: $job['queue'],
            job: $job['job'],
            exception: $job['exception'],
            failedAt: $job['failed_at'],
        );
    }
}

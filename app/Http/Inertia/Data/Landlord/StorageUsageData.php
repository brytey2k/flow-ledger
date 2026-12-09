<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Landlord;

use Spatie\LaravelData\Data;

/**
 * The attachments of one kind of record and the room they take.
 */
final class StorageUsageData extends Data
{
    public function __construct(
        /** The kind of record the files are attached to, such as "PaymentRequest". */
        public string $type,
        public int $files,
        /** Their total size, as "1.5 MB". */
        public string $size,
    ) {}

    /**
     * A size in bytes as the storage pages show it: megabytes to two places from 1 MB up, kilobytes to one below.
     *
     * @param int $bytes
     */
    public static function formatBytes(int $bytes): string
    {
        return $bytes >= 1048576 ? round($bytes / 1048576, 2) . ' MB' : round($bytes / 1024, 1) . ' KB';
    }
}

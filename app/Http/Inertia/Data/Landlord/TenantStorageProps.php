<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Landlord;

use Spatie\LaravelData\Data;

/**
 * The props of Landlord/Tenants/Storage.
 */
final class TenantStorageProps extends Data
{
    /** How many paths of each list the page shows. */
    public const int SHOWN_PATHS = 50;

    /**
     * @param LandlordTenantData $tenant
     * @param list<StorageUsageData> $usage
     * @param list<string> $orphanedFiles the first SHOWN_PATHS files on disk that no attachment references
     * @param int $orphanedCount all of them
     * @param string $orphanedSize their total size, as "1.5 MB"
     * @param list<string> $missingFiles the first SHOWN_PATHS attachments whose file is not on disk
     * @param int $missingCount all of them
     */
    public function __construct(
        public LandlordTenantData $tenant,
        public array $usage,
        public array $orphanedFiles,
        public int $orphanedCount,
        public string $orphanedSize,
        public array $missingFiles,
        public int $missingCount,
    ) {}
}

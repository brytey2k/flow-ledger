<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Landlord;

use Spatie\LaravelData\Data;

/**
 * The props of Landlord/Tenants/Health: a fresh snapshot of the tenant's workload, stuck work and storage.
 */
final class TenantHealthProps extends Data
{
    /**
     * @param LandlordTenantData $tenant
     * @param int $blockedStages
     * @param int $staleStages workflow stages active for longer than $staleDays
     * @param int $staleDays
     * @param int $overdueRetirements
     * @param int $failedJobs
     * @param int $attachments
     * @param string $storageSize the attachments' total size, as "1.5 MB" or "12.3 KB"
     * @param string|null $lastBackupAgo as "2 hours ago"; null when never
     * @param string|null $lastRestoreTestAgo
     * @param string|null $lastActivityAgo
     * @param list<CountData> $paymentRequests by status
     * @param list<CountData> $retirements by status
     * @param list<CountData> $users by status
     */
    public function __construct(
        public LandlordTenantData $tenant,
        public int $blockedStages,
        public int $staleStages,
        public int $staleDays,
        public int $overdueRetirements,
        public int $failedJobs,
        public int $attachments,
        public string $storageSize,
        public string|null $lastBackupAgo,
        public string|null $lastRestoreTestAgo,
        public string|null $lastActivityAgo,
        public array $paymentRequests,
        public array $retirements,
        public array $users,
    ) {}
}

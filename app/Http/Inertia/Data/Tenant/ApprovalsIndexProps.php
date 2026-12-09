<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Http\Inertia\Data\PaginationData;
use Spatie\LaravelData\Data;

/**
 * The props of Tenant/Approvals/Index.
 */
final class ApprovalsIndexProps extends Data
{
    /**
     * @param list<ApprovalReferralData> $referrals advisory reviews waiting on the user, newest first
     * @param list<ApprovalInboxItemData> $items this page's stages waiting on the user, newest first
     * @param PaginationData $pagination
     */
    public function __construct(
        public array $referrals,
        public array $items,
        public PaginationData $pagination,
    ) {}
}

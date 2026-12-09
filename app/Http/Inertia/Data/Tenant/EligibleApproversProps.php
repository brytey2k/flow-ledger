<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Http\Inertia\Data\PaginationData;
use Spatie\LaravelData\Data;

/**
 * The props of Tenant/Approvals/EligibleApprovers.
 */
final class EligibleApproversProps extends Data
{
    /**
     * @param int $instanceStageId
     * @param string $requestUrl
     * @param string $workflowName
     * @param string $stageName
     * @param int $eligibleApproverCount
     * @param list<string> $approverRoleNames the roles the stage draws its approvers from now
     * @param list<EligibleApproverData> $approvers this page of the approvers matching the search
     * @param PaginationData $pagination
     * @param string|null $search
     */
    public function __construct(
        /** The stage of the request's workflow: the key the page's own URL takes. */
        public int $instanceStageId,
        /** The request's own page. */
        public string $requestUrl,
        public string $workflowName,
        public string $stageName,
        /** How many users could act on the stage, before the search narrows them. */
        public int $eligibleApproverCount,
        public array $approverRoleNames,
        public array $approvers,
        public PaginationData $pagination,
        public string|null $search,
    ) {}
}

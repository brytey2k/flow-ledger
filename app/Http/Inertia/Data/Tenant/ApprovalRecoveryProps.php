<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Http\Inertia\Data\OptionData;
use Spatie\LaravelData\Data;

/**
 * The props of Tenant/Approvals/Recovery.
 */
final class ApprovalRecoveryProps extends Data
{
    /**
     * @param int $instanceStageId
     * @param string $requestUrl
     * @param string $workflowName
     * @param string $stageName
     * @param list<OptionData> $roles the roles, by name, not already configured on the stage
     */
    public function __construct(
        /** The blocked stage of the request's workflow: the key the recovery routes take. */
        public int $instanceStageId,
        /** The request's own page. */
        public string $requestUrl,
        public string $workflowName,
        public string $stageName,
        public array $roles,
    ) {}
}

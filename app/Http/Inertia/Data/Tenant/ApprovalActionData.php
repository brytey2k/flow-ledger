<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Models\Tenant\User;
use App\Models\Tenant\WorkflowAction;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;

/**
 * A decision already taken on the stage under review.
 */
final class ApprovalActionData extends Data
{
    public function __construct(
        public string|null $userName,
        /** approve, reject or send_back */
        public string $action,
        public string|null $comment,
        public CarbonImmutable|null $createdAt,
    ) {}

    public static function fromModel(WorkflowAction $action): self
    {
        /** @var User|null $user */
        $user = $action->user;

        return new self(
            userName: $user?->name,
            action: $action->action,
            comment: $action->comment === null || $action->comment === '' ? null : (string) $action->comment,
            createdAt: $action->created_at?->toImmutable(),
        );
    }
}

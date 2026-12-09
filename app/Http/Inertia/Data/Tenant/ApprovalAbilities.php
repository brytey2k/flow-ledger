<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Enums\Tenant\PermissionKey;
use App\Models\Tenant\User;
use Spatie\LaravelData\Data;

/**
 * What the reviewer may do beyond deciding, decided here so the review page only shows what the routes will allow.
 * Cancelling an abandoned document request needs `edit workflow template`, as its route does.
 */
final class ApprovalAbilities extends Data
{
    public function __construct(
        public bool $cancelDocumentRequest,
    ) {}

    public static function for(User $user): self
    {
        return new self(
            cancelDocumentRequest: $user->can(PermissionKey::EditWorkflowTemplate->value),
        );
    }
}

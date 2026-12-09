<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Enums\Tenant\PermissionKey;
use App\Models\Tenant\User;
use Spatie\LaravelData\Data;

/**
 * What the user may do with payment requests in general, decided here so the pages only show what the routes allow.
 */
final class PaymentRequestAbilities extends Data
{
    public function __construct(
        public bool $create,
    ) {}

    public static function for(User $user): self
    {
        return new self(
            create: $user->can(PermissionKey::CreatePaymentRequest->value),
        );
    }
}

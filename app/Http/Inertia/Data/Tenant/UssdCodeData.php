<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Models\Landlord\UssdChannel;
use Spatie\LaravelData\Data;

/**
 * A USSD code someone can dial.
 */
final class UssdCodeData extends Data
{
    public function __construct(
        public int $id,
        public string $name,
        public string $serviceCode,
    ) {}

    public static function fromModel(UssdChannel $channel): self
    {
        return new self(id: $channel->id, name: $channel->name, serviceCode: (string) $channel->service_code);
    }
}

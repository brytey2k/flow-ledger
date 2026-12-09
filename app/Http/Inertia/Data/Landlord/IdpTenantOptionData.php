<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Landlord;

use Spatie\LaravelData\Data;

/**
 * A tenant of the identity provider that a tenant can be linked to.
 */
final class IdpTenantOptionData extends Data
{
    public function __construct(
        /** The IdP tenant's id, which the form submits. */
        public string $id,
        public string $name,
        public string $slug,
    ) {}

    /**
     * @param list<array{id: int|string, name: string, slug: string}> $tenants as IdpTenantService::listTenants() gives them
     *
     * @return list<self>
     */
    public static function listOf(array $tenants): array
    {
        return array_map(
            static fn(array $tenant): self => new self(id: (string) $tenant['id'], name: $tenant['name'], slug: $tenant['slug']),
            $tenants,
        );
    }
}

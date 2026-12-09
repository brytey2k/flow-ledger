<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Http\Inertia\Data\OptionData;
use App\Models\Role;
use App\Models\Tenant\Branch;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Data;

/**
 * The choices of the user forms: the branches, and the roles the acting user may give.
 */
final class UserFormOptions extends Data
{
    /**
     * @param list<OptionData> $branches by name
     * @param list<OptionData> $roles by name, labelled with the role's name as stored
     */
    public function __construct(
        public array $branches,
        public array $roles,
    ) {}

    /**
     * @param Collection<int, Branch> $branches
     * @param Collection<int, Role> $roles
     */
    public static function of(Collection $branches, Collection $roles): self
    {
        return new self(
            branches: array_values($branches->map(fn(Branch $branch): OptionData => new OptionData((string) $branch->id, $branch->name))->all()),
            roles: array_values($roles->map(fn(Role $role): OptionData => new OptionData((string) $role->id, $role->name))->all()),
        );
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use Spatie\LaravelData\Data;

/**
 * The props of Tenant/Branches/Edit.
 */
final class BranchEditProps extends Data
{
    public function __construct(
        public BranchData $branch,
        public BranchFormOptions $options,
        /** How many branches sit anywhere below it: the page warns that moving it moves them too. */
        public int $descendantsCount,
        /** The branch has a cashbook, so its currency can no longer change. */
        public bool $currencyLocked,
        public BranchAbilities $can,
    ) {}
}

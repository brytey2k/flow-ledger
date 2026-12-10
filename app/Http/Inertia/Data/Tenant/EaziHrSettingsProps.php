<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use Spatie\LaravelData\Data;

/**
 * The props of Tenant/EaziHr/Settings.
 */
final class EaziHrSettingsProps extends Data
{
    public function __construct(
        public bool $enabled,
        /** The IAM client eazi-hr signs in as when it writes staff records. */
        public string|null $clientId,
        /** The eazi-hr address payroll deduction requests are sent to. */
        public string|null $baseUrl,
        /** The eazi-hr organisation deduction requests belong to, set from the sign-in organisation; null until linked. */
        public string|null $resource,
        /** The address eazi-hr writes staff records to, for the eazi-hr administrator. */
        public string $employeesEndpoint,
        /** How many staff records are linked to eazi-hr. */
        public int $linkedStaff,
    ) {}
}

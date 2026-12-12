<?php

declare(strict_types=1);

namespace App\DTOs\Tenant;

use App\Enums\Tenant\StaffStatus;

/** An employee as eazi-hr sends it (docs/integrations/eazi-hr.md, section 2). */
readonly class EaziHrEmployeeDto
{
    public function __construct(
        public string $externalId,
        public int $version,
        public string|null $staffNumber,
        public string $firstName,
        public string $lastName,
        public string|null $email,
        public string|null $phone,
        public string|null $department,
        public string|null $position,
        public string|null $branch,
        public string|null $hiredOn,
        public string|null $terminatedOn,
        public StaffStatus $status,
    ) {}
}

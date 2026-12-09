<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant\Reports;

use App\Http\Inertia\Data\OptionData;
use App\Http\Inertia\Data\PaginationData;
use Spatie\LaravelData\Data;

/**
 * The props of Tenant/Reports/DisbursementRegister.
 */
final class DisbursementRegisterProps extends Data
{
    /**
     * @param string $dateFrom
     * @param string $dateTo
     * @param list<OptionData> $branches the branches the user may filter by
     * @param string|null $branchId
     * @param string|null $method the payment method filtered by
     * @param list<string> $methods every payment method's value
     * @param list<DisbursementRegisterRowData> $disbursements this page's disbursements
     * @param PaginationData $pagination
     */
    public function __construct(
        public string $dateFrom,
        public string $dateTo,
        public array $branches,
        public string|null $branchId,
        public string|null $method,
        public array $methods,
        public array $disbursements,
        public PaginationData $pagination,
    ) {}
}

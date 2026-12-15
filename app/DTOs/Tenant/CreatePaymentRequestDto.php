<?php

declare(strict_types=1);

namespace App\DTOs\Tenant;

readonly class CreatePaymentRequestDto
{
    /**
     * @param int $staffId
     * @param int $branchId
     * @param string $type
     * @param string|null $notes
     * @param list<PaymentRequestItemDto> $items
     * @param string|null $ussdSessionId set for a request made by USSD
     */
    public function __construct(
        public int $staffId,
        public int $branchId,
        public string $type,
        public string|null $notes,
        public array $items,
        public string|null $ussdSessionId = null,
    ) {}
}

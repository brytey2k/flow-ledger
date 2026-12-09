<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Models\Tenant\AccountingAccountMapping;
use Spatie\LaravelData\Data;

/**
 * A Business account picked for one of flow-ledger's ledger roles, in the shape the account picker takes.
 */
final class BusinessAccountData extends Data
{
    public function __construct(
        /** Business's id for the account. */
        public int $id,
        /** Its code and name: "1150 — Staff Advances". */
        public string $text,
    ) {}

    public static function fromMapping(AccountingAccountMapping|null $mapping): self|null
    {
        return $mapping === null ? null : new self(
            id: $mapping->business_account_id,
            text: "{$mapping->business_account_code} — {$mapping->business_account_name}",
        );
    }
}

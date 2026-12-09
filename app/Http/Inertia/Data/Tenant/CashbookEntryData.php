<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Models\Tenant\CashbookEntry;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use Spatie\LaravelData\Data;

/**
 * A line of a branch's cashbook.
 */
final class CashbookEntryData extends Data
{
    public function __construct(
        public int $id,
        public CarbonImmutable $entryDate,
        public string $description,
        /** The notes cut to 60 characters, as the list shows them; null when there are none. */
        public string|null $notesExcerpt,
        public string|null $reference,
        /** debit (cash in) or credit (cash out) */
        public string $type,
        /** The sum without its currency symbol: "1,250.00". */
        public string $amount,
        /** Whether someone keyed it in, rather than a disbursement or retirement posting it; only these can be deleted. */
        public bool $isManual,
    ) {}

    public static function fromModel(CashbookEntry $entry): self
    {
        return new self(
            id: $entry->id,
            entryDate: $entry->entry_date->toImmutable(),
            description: $entry->description,
            notesExcerpt: $entry->notes ? Str::limit($entry->notes, 60) : null,
            reference: $entry->reference,
            type: $entry->type,
            amount: number_format((float) $entry->amount, 2),
            isManual: $entry->isManual(),
        );
    }
}

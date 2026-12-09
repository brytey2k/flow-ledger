<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Landlord;

use App\Enums\TenantDataTool;
use App\Http\Inertia\Data\OptionData;
use Illuminate\Support\Str;
use Spatie\LaravelData\Data;

/**
 * A data tool the data tools page offers, and what its form asks for.
 */
final class DataToolData extends Data
{
    /**
     * @param string $value the tool's key, which the preview and run routes take
     * @param string $label
     * @param string $description
     * @param bool $destructive whether running it deletes data: the tenant's name must be typed to run it
     * @param bool $dateRange whether it can be limited to a date range
     * @param list<OptionData> $statuses the statuses it can be limited to; empty when it cannot be
     * @param bool $keepDrafts whether it can leave drafts alone
     */
    public function __construct(
        public string $value,
        public string $label,
        public string $description,
        public bool $destructive,
        public bool $dateRange,
        public array $statuses,
        public bool $keepDrafts,
    ) {}

    public static function fromEnum(TenantDataTool $tool): self
    {
        return new self(
            value: $tool->value,
            label: $tool->label(),
            description: $tool->description(),
            destructive: $tool->isDestructive(),
            dateRange: $tool->supportsDateRange(),
            statuses: $tool->supportsStatusFilter()
                ? array_map(static fn(string $status): OptionData => new OptionData(value: $status, label: Str::headline($status)), $tool->statusOptions())
                : [],
            keepDrafts: $tool->supportsKeepDrafts(),
        );
    }
}

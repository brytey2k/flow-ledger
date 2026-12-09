<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Landlord;

use App\Models\Landlord\AuditLog;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use Spatie\LaravelData\Data;

/**
 * A run of a data tool (or another recorded admin action) on a tenant, as the run history lists it.
 */
final class DataToolRunData extends Data
{
    /**
     * @param int $id
     * @param string $label what was run
     * @param string $status `queued`, `running`, `completed` or `failed`
     * @param string $statusLabel the status as words
     * @param string|null $userEmail the system admin who ran it, when known
     * @param CarbonImmutable|null $createdAt
     * @param list<CountData> $result the rows it affected, by table; empty while it has none
     * @param bool $hasExport whether it left a file to download (an export)
     * @param string|null $error why it failed
     */
    public function __construct(
        public int $id,
        public string $label,
        public string $status,
        public string $statusLabel,
        public string|null $userEmail,
        public CarbonImmutable|null $createdAt,
        public array $result,
        public bool $hasExport,
        public string|null $error,
    ) {}

    public static function fromModel(AuditLog $run): self
    {
        return new self(
            id: $run->id,
            label: $run->label(),
            status: $run->status->value,
            statusLabel: Str::headline($run->status->value),
            userEmail: $run->landlord_user_email,
            createdAt: $run->created_at?->toImmutable(),
            result: CountData::listOf($run->result ?? []),
            hasExport: $run->artifact_path !== null,
            error: $run->error,
        );
    }
}

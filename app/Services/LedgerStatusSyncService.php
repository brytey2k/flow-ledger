<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Tenant\LedgerPosting;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Keeps each posting's status in step with Business by reading Business's change feed for this integration:
 * received, posted, blocked, failed, reversed or rejected, with the journal number and any error. Pages are
 * read up to the watermark fixed by the first page, and the cursor is saved with each page applied.
 */
class LedgerStatusSyncService
{
    public const string CHANGES_PATH = '/api/v1/external-journals/changes';

    public function __construct(
        private readonly AccountingIntegrationService $integration,
        private readonly AccountingBusinessClient $client,
        private readonly LedgerDeliveryService $delivery,
        private readonly SettingsService $settings,
    ) {}

    /**
     * @throws RuntimeException When Business does not answer the change feed
     *
     * @return int How many postings were updated
     */
    public function sync(): int
    {
        $destination = $this->integration->isActive() ? $this->integration->destination() : null;
        if ($destination === null) {
            return 0;
        }

        $destinationKey = hash('sha256', json_encode($destination, JSON_THROW_ON_ERROR));
        $saved = $this->settings->getAccountingChangesCursor();
        $cursor = $saved['destination'] === $destinationKey ? $saved['cursor'] : 0;
        $through = null;
        $updated = 0;

        do {
            $response = $this->client->request($destination, 'GET', self::CHANGES_PATH, array_filter(
                ['after' => $cursor, 'through' => $through, 'per_page' => 100],
                fn(mixed $value): bool => $value !== null,
            ));

            if (! $response->successful()) {
                throw new RuntimeException("Business's change feed answered HTTP {$response->status()}.");
            }

            $through ??= $response->json('through');
            $rows = $response->json('data');
            $nextCursor = $response->json('next_cursor');

            $updated += DB::transaction(function () use ($rows, $nextCursor, &$cursor, $destinationKey): int {
                $applied = 0;
                foreach (is_array($rows) ? $rows : [] as $row) {
                    $data = is_array($row) && is_array($row['data'] ?? null) ? $row['data'] : [];
                    $entry = is_array($data['entry'] ?? null) ? $data['entry'] : null;
                    $posting = is_string($entry['external_id'] ?? null)
                        ? LedgerPosting::query()->where('external_id', $entry['external_id'])->lockForUpdate()->first()
                        : null;

                    if ($entry !== null && $posting !== null) {
                        $this->delivery->applyEntry($posting, $entry);
                        $posting->save();
                        $applied++;
                    }
                }

                if (is_int($nextCursor)) {
                    $cursor = $nextCursor;
                }
                $this->settings->setAccountingChangesCursor($destinationKey, $cursor);

                return $applied;
            });
        } while ($response->json('has_more') === true);

        return $updated;
    }
}

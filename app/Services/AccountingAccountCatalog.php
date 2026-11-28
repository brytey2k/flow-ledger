<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Tenant\LedgerPosting;
use RuntimeException;

/**
 * The Business ledger accounts this tenant may post to: those Business has mapped to flow-ledger's integration.
 * Used to search accounts while picking them, and to check picked accounts against Business before saving.
 *
 * @phpstan-import-type Destination from LedgerPosting
 *
 * @phpstan-type BusinessAccount array{id: int, code: string, name: string}
 */
class AccountingAccountCatalog
{
    public const string ACCOUNTS_PATH = '/api/v1/external-journals/accounts';

    public function __construct(
        private readonly AccountingBusinessClient $client,
        private readonly AccountingTenantResource $resource,
    ) {}

    /**
     * @param string $baseUrl
     * @param string $query
     *
     * @throws RuntimeException When Business can't be asked
     *
     * @return list<BusinessAccount>
     */
    public function search(string $baseUrl, string $query): array
    {
        return $this->fetch($this->destination($baseUrl), ['search' => $query, 'per_page' => 25]);
    }

    /**
     * The accounts among these ids that Business still offers, keyed by id.
     *
     * @param string $baseUrl
     * @param list<int> $ids
     *
     * @throws RuntimeException When Business can't be asked
     *
     * @return array<int, BusinessAccount>
     */
    public function find(string $baseUrl, array $ids): array
    {
        $found = [];
        foreach (array_chunk(array_values(array_unique($ids)), 100) as $chunk) {
            foreach ($this->fetch($this->destination($baseUrl), ['ids' => $chunk, 'per_page' => 100]) as $account) {
                if (in_array($account['id'], $chunk, true)) {
                    $found[$account['id']] = $account;
                }
            }
        }

        return $found;
    }

    /**
     * Checks this tenant can reach Business and read its accounts.
     *
     * @param string $baseUrl
     *
     * @throws RuntimeException With the reason it can't
     */
    public function check(string $baseUrl): void
    {
        $this->fetch($this->destination($baseUrl), ['per_page' => 1]);
    }

    /**
     * @param string $baseUrl
     *
     * @return Destination
     */
    private function destination(string $baseUrl): array
    {
        $resource = $this->resource->current();
        $clientId = config()->string('accounting-integration.client_id', '');
        if ($resource === null || $clientId === '') {
            throw new RuntimeException('Link this organisation to IAM and configure the accounting IAM client before choosing accounts.');
        }

        return ['base_url' => rtrim($baseUrl, '/'), 'resource' => $resource, 'client_id' => $clientId];
    }

    /**
     * @param Destination $destination
     * @param array<string, mixed> $query
     *
     * @return list<BusinessAccount>
     */
    private function fetch(array $destination, array $query): array
    {
        $response = $this->client->request($destination, 'GET', self::ACCOUNTS_PATH, $query);
        $data = $response->json('data');
        if (! $response->successful() || ! is_array($data) || ! array_is_list($data) || count($data) > 100) {
            throw new RuntimeException("Business's account list is unavailable (HTTP {$response->status()}).");
        }

        $accounts = [];
        foreach ($data as $account) {
            if (! is_array($account) || ! is_int($account['id'] ?? null) || $account['id'] < 1
                || ! is_string($account['code'] ?? null) || $account['code'] === ''
                || ! is_string($account['name'] ?? null) || $account['name'] === '') {
                throw new RuntimeException('Business returned an account flow-ledger cannot read.');
            }

            $accounts[] = ['id' => $account['id'], 'code' => $account['code'], 'name' => $account['name']];
        }

        return $accounts;
    }
}

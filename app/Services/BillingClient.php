<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\BillingSignature;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Flow Ledger's signed calls to Eazi billing: the daily entitlements pull and the daily staff counts. Each call is
 * signed over "{METHOD} {path and query}\n{body}"; billing's entitlements answers are signed over their body, and an
 * answer whose signature doesn't check out is refused.
 */
class BillingClient
{
    /** The most counts billing takes in one call. */
    public const int COUNTS_PER_CALL = 500;

    /**
     * One page of every tenant's entitlements.
     *
     * @param int $page
     *
     * @return array{data: list<array<mixed>>, next_page: int|null}
     */
    public function entitlementsPage(int $page): array
    {
        $response = $this->send('GET', '/api/v1/entitlements/' . $this->product() . '?page=' . $page);
        $this->ensureSignedByBilling($response);

        $body = $response->throw()->json();
        $data = is_array($body) && is_array($body['data'] ?? null) ? array_values(array_filter($body['data'], is_array(...))) : [];
        $nextPage = is_array($body) && is_int($body['next_page'] ?? null) ? $body['next_page'] : null;

        return ['data' => $data, 'next_page' => $nextPage];
    }

    /**
     * Reports how many active staff members each tenant has.
     *
     * @param list<array{iam_tenant_id: string, quantity: int}> $counts at most COUNTS_PER_CALL
     *
     * @return array{recorded: int, unknown: list<string>}
     */
    public function reportCounts(array $counts): array
    {
        $body = $this->send('POST', '/api/v1/usage/' . $this->product(), (string) json_encode(['counts' => $counts], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES))
            ->throw()
            ->json();

        $unknown = is_array($body) && is_array($body['unknown'] ?? null) ? array_values(array_filter($body['unknown'], is_string(...))) : [];

        return ['recorded' => is_array($body) && is_int($body['recorded'] ?? null) ? $body['recorded'] : 0, 'unknown' => $unknown];
    }

    private function send(string $method, string $pathAndQuery, string $body = ''): Response
    {
        $timestamp = now()->getTimestamp();
        $request = Http::withHeaders([
            BillingSignature::TIMESTAMP_HEADER => (string) $timestamp,
            BillingSignature::SIGNATURE_HEADER => BillingSignature::sign(BillingSignature::requestContent($method, $pathAndQuery, $body), $this->secret(), $timestamp),
        ])->acceptJson()->timeout(30);

        $url = config()->string('billing.url') . $pathAndQuery;

        return $method === 'GET' ? $request->get($url) : $request->withBody($body, 'application/json')->post($url);
    }

    private function ensureSignedByBilling(Response $response): void
    {
        $isSigned = BillingSignature::verify($response->body(), $this->secret(), $response->header(BillingSignature::TIMESTAMP_HEADER), $response->header(BillingSignature::SIGNATURE_HEADER));

        if (! $isSigned) {
            throw new RuntimeException('Billing\'s answer is not signed with the shared secret (HTTP ' . $response->status() . ').');
        }
    }

    private function product(): string
    {
        return config()->string('billing.product');
    }

    private function secret(): string
    {
        return config()->string('billing.secret');
    }
}

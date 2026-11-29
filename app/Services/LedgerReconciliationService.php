<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\Tenant\LedgerPostingKind;
use App\Enums\Tenant\LedgerPostingStatus;
use App\Enums\Tenant\LedgerReconciliationDifference as DifferenceType;
use App\Enums\Tenant\LedgerReconciliationStatus;
use App\Enums\Tenant\PermissionKey;
use App\Models\Tenant\AccountingAccountMapping;
use App\Models\Tenant\CashbookEntry;
use App\Models\Tenant\LedgerPosting;
use App\Models\Tenant\LedgerReconciliation;
use App\Models\Tenant\User;
use App\Notifications\LedgerReconciliationDifferencesNotification;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use RuntimeException;
use Throwable;

/**
 * Reconciles one calendar month of journals with Business, the way Business asks senders to: Business can tell
 * which journals it received but didn't post, but never which movements it was never sent, so flow-ledger
 * compares its own complete set with Business's.
 *
 * Three checks: cash movements on or after go-live that have no journal; each journal against Business's list
 * (missing, unknown, or with different amounts; statuses the change feed missed are corrected on the way); and
 * the debits and credits posted to each Business account against Business's ledger (or, from a Business that
 * can't break its ledger down by account, the month's posted total per currency). Only ever called from the scheduler or a queued job,
 * and never while the integration is off. A failure to read Business is recorded on the month, never thrown.
 *
 * @phpstan-import-type Destination from LedgerPosting
 * @phpstan-import-type CurrencyTotals from LedgerReconciliation
 * @phpstan-import-type AccountTotals from LedgerReconciliation
 * @phpstan-import-type Difference from LedgerReconciliation
 */
class LedgerReconciliationService
{
    private const string JOURNALS_PATH = '/api/v1/external-journals/journals';

    private const string RECONCILIATION_PATH = '/api/v1/external-journals/reconciliation';

    private const int PAGE_SIZE = 200;

    private const int MAX_PAGES = 100;

    private const int DIFFERENCES_KEPT = 500;

    private const string FAILED = 'Business could not be read, so this month was not reconciled. It will be tried again tonight.';

    /** Journals flow-ledger still has to send; the Ledger Postings tiles already flag them. */
    private const array UNSENT = [LedgerPostingStatus::Pending, LedgerPostingStatus::AwaitingMapping, LedgerPostingStatus::Unprepared];

    /** Journals whose lines are in Business's ledger: Business's ledger totals are gross, so a reversed one stays. */
    private const array POSTED = [LedgerPostingStatus::Posted, LedgerPostingStatus::Reversed];

    public function __construct(
        private readonly AccountingIntegrationService $integration,
        private readonly AccountingBusinessClient $client,
        private readonly LedgerDeliveryService $delivery,
        private readonly SettingsService $settings,
    ) {}

    /**
     * Returns null, without contacting Business, while the integration is off or has nowhere to send.
     *
     * @param CarbonImmutable $month
     */
    public function reconcile(CarbonImmutable $month): LedgerReconciliation|null
    {
        $destination = $this->integration->isActive() ? $this->integration->destination() : null;
        if ($destination === null) {
            return null;
        }

        $from = $month->startOfMonth();
        $to = $month->endOfMonth();
        $reconciliation = LedgerReconciliation::query()->firstOrNew(['period' => $from->toDateString()]);

        try {
            $business = $this->businessJournals($destination, $from, $to);
            [$asOfSequence, $ledgerTotals, $businessAccounts] = $this->businessLedger($destination, $from, $to);
        } catch (Throwable $exception) {
            report($exception);
            $reconciliation->fill([
                'status' => LedgerReconciliationStatus::Failed,
                'totals' => [],
                'account_totals' => [],
                'differences' => [],
                'difference_count' => 0,
                'corrected_count' => 0,
                'unsent_count' => 0,
                'error' => self::FAILED,
                'ran_at' => now(),
            ])->save();

            return $reconciliation;
        }

        $differences = $this->movementsNeverSent($from, $to);
        $corrected = 0;
        $unsent = 0;
        $postings = LedgerPosting::query()
            ->whereRaw("(source_snapshot->>'date')::date between ? and ?", [$from->toDateString(), $to->toDateString()])
            ->orderBy('id')
            ->get();

        foreach ($postings as $posting) {
            $row = $business->pull($posting->external_id);

            if ($row === null) {
                if ($posting->receipt_id !== null) {
                    $differences[] = $this->difference(DifferenceType::MissingInBusiness, $posting, flowLedgerAmount: $posting->total());
                } elseif (in_array($posting->status, self::UNSENT, true)) {
                    $unsent++;
                }

                continue;
            }

            $businessCurrency = is_string($row['currency'] ?? null) ? $row['currency'] : null;
            $businessAmount = Money::of($row['debit_total'] ?? null);
            if ($businessCurrency !== $posting->source_snapshot['currency'] || bccomp($businessAmount, $posting->total(), 2) !== 0) {
                $differences[] = $this->difference(DifferenceType::AmountsDiffer, $posting, flowLedgerAmount: $posting->total(), businessAmount: $businessAmount, currency: $businessCurrency);
            }

            if ($this->correct($posting, $row)) {
                $corrected++;
            }
        }

        foreach ($business as $externalId => $row) {
            $differences[] = [
                'type' => DifferenceType::UnknownToFlowLedger->value,
                'external_id' => (string) $externalId,
                'posting_id' => null,
                'cashbook_entry_id' => null,
                'account' => null,
                'date' => is_string($row['requested_accounting_date'] ?? null) ? $row['requested_accounting_date'] : null,
                'currency' => is_string($row['currency'] ?? null) ? $row['currency'] : null,
                'flow_ledger_amount' => null,
                'business_amount' => Money::of($row['debit_total'] ?? null),
            ];
        }

        $totals = $this->totals($postings, $business->all(), $ledgerTotals);
        $accountTotals = $businessAccounts === null ? [] : $this->accountTotals($postings, $businessAccounts);

        if ($businessAccounts === null) {
            // An older Business that can't say per account: compare each currency's total instead.
            foreach ($totals as $currency => $currencyTotals) {
                $ledgerTotal = $currencyTotals['business_ledger_total'] ?? Money::ZERO;
                if (bccomp($currencyTotals['posted_total'], $ledgerTotal, 2) !== 0) {
                    $differences[] = [
                        'type' => DifferenceType::LedgerTotalsDiffer->value,
                        'external_id' => null,
                        'posting_id' => null,
                        'cashbook_entry_id' => null,
                        'account' => null,
                        'date' => null,
                        'currency' => $currency,
                        'flow_ledger_amount' => $currencyTotals['posted_total'],
                        'business_amount' => $ledgerTotal,
                    ];
                }
            }
        }

        // Each account's rows add up to its currency's ledger total, so a currency that is off shows here too.
        foreach ($accountTotals as $account) {
            if (! LedgerReconciliation::accountAgrees($account)) {
                $differences[] = [
                    'type' => DifferenceType::AccountTotalsDiffer->value,
                    'external_id' => null,
                    'posting_id' => null,
                    'cashbook_entry_id' => null,
                    'account' => $account['account'],
                    'date' => null,
                    'currency' => $account['currency'],
                    'flow_ledger_amount' => bcsub($account['debit_total'], $account['credit_total'], 2),
                    'business_amount' => bcsub($account['business_debit_total'], $account['business_credit_total'], 2),
                ];
            }
        }

        $reconciliation->fill([
            'status' => $differences === [] ? LedgerReconciliationStatus::Matched : LedgerReconciliationStatus::Differences,
            'totals' => $totals,
            'account_totals' => $accountTotals,
            'differences' => array_slice($differences, 0, self::DIFFERENCES_KEPT),
            'difference_count' => count($differences),
            'corrected_count' => $corrected,
            'unsent_count' => $unsent,
            'as_of_sequence' => $asOfSequence,
            'error' => null,
            'ran_at' => now(),
        ])->save();

        $this->notifyOnce($reconciliation, $differences);

        return $reconciliation;
    }

    /**
     * Every journal Business holds from flow-ledger for the month, by external id.
     *
     * @param Destination $destination
     * @param CarbonImmutable $from
     * @param CarbonImmutable $to
     *
     * @return Collection<string, array<array-key, mixed>>
     */
    private function businessJournals(array $destination, CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        /** @var array<string, array<array-key, mixed>> $journals */
        $journals = [];
        $after = 0;

        for ($page = 0; $page < self::MAX_PAGES; $page++) {
            $response = $this->client->request($destination, 'GET', self::JOURNALS_PATH, [
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
                'date_basis' => 'requested',
                'per_page' => self::PAGE_SIZE,
                'after' => $after,
            ]);
            if (! $response->successful()) {
                throw new RuntimeException("Business's journal list answered HTTP {$response->status()}.");
            }

            $rows = $response->json('data');
            foreach (is_array($rows) ? $rows : [] as $row) {
                if (is_array($row) && is_string($row['external_id'] ?? null)) {
                    $journals[$row['external_id']] = $row;
                }
            }

            $next = $response->json('next_cursor');
            if ($response->json('has_more') !== true || ! is_int($next) || $next <= $after) {
                return collect($journals);
            }
            $after = $next;
        }

        throw new RuntimeException('Business listed more than ' . (self::MAX_PAGES * self::PAGE_SIZE) . ' journals for one month.');
    }

    /**
     * Business's change-feed position, its ledger's debit total per currency, and the debits and credits it posted
     * to each account, all from the lines it actually posted. The accounts are null from a Business too old to
     * list them.
     *
     * @param Destination $destination
     * @param CarbonImmutable $from
     * @param CarbonImmutable $to
     *
     * @return array{0: int|null, 1: array<string, numeric-string>, 2: list<array{currency: string, account_id: int, account_code: string, debit_total: numeric-string, credit_total: numeric-string}>|null}
     */
    private function businessLedger(array $destination, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $response = $this->client->request($destination, 'GET', self::RECONCILIATION_PATH, [
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'date_basis' => 'requested',
        ]);
        if (! $response->successful()) {
            throw new RuntimeException("Business's reconciliation answered HTTP {$response->status()}.");
        }

        $totals = [];
        $rows = $response->json('data.ledger_totals');
        foreach (is_array($rows) ? $rows : [] as $row) {
            if (is_array($row) && is_string($row['currency'] ?? null)) {
                $totals[$row['currency']] = Money::of($row['debit_total'] ?? null);
            }
        }
        $sequence = $response->json('data.as_of_sequence');

        $accountRows = $response->json('data.ledger_account_totals');
        $accounts = null;
        if (is_array($accountRows)) {
            $accounts = [];
            foreach ($accountRows as $row) {
                if (is_array($row) && is_string($row['currency'] ?? null) && is_int($row['account_id'] ?? null)) {
                    $accounts[] = [
                        'currency' => $row['currency'],
                        'account_id' => $row['account_id'],
                        'account_code' => is_string($row['account_code'] ?? null) ? $row['account_code'] : (string) $row['account_id'],
                        'debit_total' => Money::of($row['debit_total'] ?? null),
                        'credit_total' => Money::of($row['credit_total'] ?? null),
                    ];
                }
            }
        }

        return [is_int($sequence) ? $sequence : null, $totals, $accounts];
    }

    /**
     * Cash movements dated in the month, on or after go-live, whose movement has no journal. A disbursement or
     * settlement journal belongs to its request; a manual receipt's belongs to the cashbook entry itself.
     *
     * @param CarbonImmutable $from
     * @param CarbonImmutable $to
     *
     * @return list<Difference>
     */
    private function movementsNeverSent(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $liveFrom = $this->settings->getAccountingIntegrationSettings()['live_from'];
        if ($liveFrom === null) {
            return [];
        }

        $entries = CashbookEntry::query()
            ->with('cashbook.currency')
            ->whereBetween('entry_date', [max($liveFrom, $from->toDateString()), $to->toDateString()])
            ->orderBy('entry_date')
            ->orderBy('id')
            ->get();
        if ($entries->isEmpty()) {
            return [];
        }

        $movement = fn(CashbookEntry $entry): string => $entry->sourceable_id === null
            ? $entry->getMorphClass() . '|' . $entry->id
            : $entry->sourceable_type . '|' . $entry->sourceable_id;

        $recorded = LedgerPosting::query()
            ->where('kind', LedgerPostingKind::Entry)
            ->where(function ($query) use ($entries): void {
                $entries->groupBy(fn(CashbookEntry $entry): string => $entry->sourceable_id === null ? $entry->getMorphClass() : (string) $entry->sourceable_type)
                    ->each(fn(Collection $group, string $type) => $query->orWhere(fn($query) => $query
                        ->where('sourceable_type', $type)
                        ->whereIn('sourceable_id', $group->map(fn(CashbookEntry $entry): int => $entry->sourceable_id ?? $entry->id)->all())));
            })
            ->get(['sourceable_type', 'sourceable_id'])
            ->mapWithKeys(fn(LedgerPosting $posting): array => [$posting->sourceable_type . '|' . $posting->sourceable_id => true]);

        return array_values($entries
            ->reject(fn(CashbookEntry $entry): bool => $recorded->has($movement($entry)))
            ->map(fn(CashbookEntry $entry): array => [
                'type' => DifferenceType::NeverSent->value,
                'external_id' => null,
                'posting_id' => null,
                'cashbook_entry_id' => $entry->id,
                'account' => null,
                'date' => $entry->entry_date->toDateString(),
                'currency' => strtoupper((string) $entry->cashbook->currency->short_name),
                'flow_ledger_amount' => Money::of($entry->amount),
                'business_amount' => null,
            ])
            ->all());
    }

    /**
     * Brings the journal's status up to date from Business's entry, under a row lock, when the change feed missed
     * a change or a send never heard Business's answer.
     *
     * @param LedgerPosting $posting
     * @param array<array-key, mixed> $row
     */
    private function correct(LedgerPosting $posting, array $row): bool
    {
        if ($posting->receipt_id !== null && ($row['status'] ?? null) === $posting->status->value) {
            return false;
        }

        DB::transaction(function () use ($posting, $row): void {
            $locked = LedgerPosting::query()->lockForUpdate()->findOrFail($posting->id);
            $this->delivery->applyEntry($locked, $row);
            $locked->save();
            $posting->setRawAttributes($locked->getAttributes(), true);
        });

        return true;
    }

    /**
     * @param Collection<int, LedgerPosting> $postings
     * @param array<string, array<array-key, mixed>> $unmatched Journals only Business holds
     * @param array<string, numeric-string> $ledgerTotals
     *
     * @return array<string, CurrencyTotals>
     */
    private function totals(Collection $postings, array $unmatched, array $ledgerTotals): array
    {
        $totals = [];
        $blank = fn(): array => ['journals' => 0, 'total' => Money::ZERO, 'posted_total' => Money::ZERO, 'business_journals' => 0, 'business_total' => Money::ZERO, 'business_ledger_total' => null];

        foreach ($postings as $posting) {
            if ($posting->source_snapshot['lines'] === []) {
                continue;
            }
            $currency = $posting->source_snapshot['currency'];
            $totals[$currency] ??= $blank();
            $totals[$currency]['journals']++;
            $totals[$currency]['total'] = bcadd($totals[$currency]['total'], $posting->total(), 2);
            if (in_array($posting->status, self::POSTED, true)) {
                $totals[$currency]['posted_total'] = bcadd($totals[$currency]['posted_total'], $posting->total(), 2);
            }
            if ($posting->receipt_id !== null) {
                $totals[$currency]['business_journals']++;
                $totals[$currency]['business_total'] = bcadd($totals[$currency]['business_total'], $posting->total(), 2);
            }
        }

        foreach ($unmatched as $row) {
            $currency = is_string($row['currency'] ?? null) ? $row['currency'] : '';
            $totals[$currency] ??= $blank();
            $totals[$currency]['business_journals']++;
            $totals[$currency]['business_total'] = bcadd($totals[$currency]['business_total'], Money::of($row['debit_total'] ?? null), 2);
        }

        foreach ($ledgerTotals as $currency => $ledgerTotal) {
            $totals[$currency] ??= $blank();
            $totals[$currency]['business_ledger_total'] = $ledgerTotal;
        }
        ksort($totals);

        return $totals;
    }

    /**
     * The debits and credits each Business account took from the month's posted journals, on both sides. flow-ledger
     * sends Business's own account ids, so its side comes from the journals as sent; an account appears when either
     * side posted to it, named as it was mapped (or by Business's code once the mapping is gone).
     *
     * @param Collection<int, LedgerPosting> $postings
     * @param list<array{currency: string, account_id: int, account_code: string, debit_total: numeric-string, credit_total: numeric-string}> $businessAccounts
     *
     * @return list<AccountTotals>
     */
    private function accountTotals(Collection $postings, array $businessAccounts): array
    {
        $mapped = AccountingAccountMapping::query()
            ->get(['business_account_id', 'business_account_code', 'business_account_name'])
            ->keyBy('business_account_id');
        $businessCodes = array_column($businessAccounts, 'account_code', 'account_id');
        $label = function (int $accountId) use ($mapped, $businessCodes): string {
            $mapping = $mapped->get($accountId);

            return $mapping === null
                ? ($businessCodes[$accountId] ?? '#' . $accountId)
                : $mapping->business_account_code . ' · ' . $mapping->business_account_name;
        };

        /** @return AccountTotals */
        $blank = fn(string $currency, int $accountId): array => [
            'currency' => $currency,
            'account_id' => $accountId,
            'account' => $label($accountId),
            'debit_total' => Money::ZERO,
            'credit_total' => Money::ZERO,
            'business_debit_total' => Money::ZERO,
            'business_credit_total' => Money::ZERO,
        ];

        /** @var array<string, AccountTotals> $accounts */
        $accounts = [];
        foreach ($postings as $posting) {
            if ($posting->payload === null || ! in_array($posting->status, self::POSTED, true)) {
                continue;
            }
            $currency = $posting->payload['currency'];
            foreach ($posting->payload['lines'] as $line) {
                $account = $accounts[$currency . '|' . $line['account_id']] ?? $blank($currency, $line['account_id']);
                if ($line['side'] === 'debit') {
                    $account['debit_total'] = bcadd($account['debit_total'], $line['amount'], 2);
                } else {
                    $account['credit_total'] = bcadd($account['credit_total'], $line['amount'], 2);
                }
                $accounts[$currency . '|' . $line['account_id']] = $account;
            }
        }

        foreach ($businessAccounts as $businessAccount) {
            $key = $businessAccount['currency'] . '|' . $businessAccount['account_id'];
            $accounts[$key] = [
                ...$accounts[$key] ?? $blank($businessAccount['currency'], $businessAccount['account_id']),
                'business_debit_total' => $businessAccount['debit_total'],
                'business_credit_total' => $businessAccount['credit_total'],
            ];
        }

        usort($accounts, fn(array $a, array $b): int => [$a['currency'], $a['account']] <=> [$b['currency'], $b['account']]);

        return $accounts;
    }

    /**
     * Emails the people who look after the integration when the month shows differences they haven't been told
     * about yet. A month that matches again clears the record, so differences that come back are told again.
     *
     * @param LedgerReconciliation $reconciliation
     * @param list<Difference> $differences
     */
    private function notifyOnce(LedgerReconciliation $reconciliation, array $differences): void
    {
        if ($differences === []) {
            $reconciliation->update(['notified_fingerprint' => null]);

            return;
        }

        $keys = array_map(fn(array $difference): string => implode('|', [
            $difference['type'],
            $difference['external_id'] ?? '',
            $difference['cashbook_entry_id'] ?? '',
            $difference['account'] ?? '',
            $difference['currency'] ?? '',
            $difference['flow_ledger_amount'] ?? '',
            $difference['business_amount'] ?? '',
        ]), $differences);
        sort($keys);
        $fingerprint = hash('sha256', implode("\n", $keys));

        if ($fingerprint === $reconciliation->notified_fingerprint) {
            return;
        }

        $recipients = User::permission(PermissionKey::ManageAccountingIntegration->value)->get();
        if ($recipients->isNotEmpty()) {
            Notification::send($recipients, new LedgerReconciliationDifferencesNotification($reconciliation->period->toDateString(), count($differences)));
        }
        $reconciliation->update(['notified_fingerprint' => $fingerprint]);
    }

    /**
     * @param DifferenceType $type
     * @param LedgerPosting $posting
     * @param numeric-string|null $flowLedgerAmount
     * @param numeric-string|null $businessAmount
     * @param string|null $currency
     *
     * @return Difference
     */
    private function difference(DifferenceType $type, LedgerPosting $posting, string|null $flowLedgerAmount = null, string|null $businessAmount = null, string|null $currency = null): array
    {
        return [
            'type' => $type->value,
            'external_id' => $posting->external_id,
            'posting_id' => $posting->id,
            'cashbook_entry_id' => null,
            'account' => null,
            'date' => $posting->source_snapshot['date'],
            'currency' => $currency ?? $posting->source_snapshot['currency'],
            'flow_ledger_amount' => $flowLedgerAmount,
            'business_amount' => $businessAmount,
        ];
    }
}

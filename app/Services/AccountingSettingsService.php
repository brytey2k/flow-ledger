<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\Tenant\LedgerPostingStatus;
use App\Http\Requests\Tenant\AccountingIntegrationSettingsRequest;
use App\Models\Tenant\AccountingAccountMapping;
use App\Models\Tenant\LedgerPosting;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Saves the integration settings and the Business account picked for each account role. A newly picked account
 * is checked against Business first, never trusted from the form; accounts already checked for the same Business
 * URL are kept as they are, so a Business outage can't stop a tenant switching the integration off.
 *
 * @phpstan-import-type AccountPick from AccountingIntegrationSettingsRequest
 */
class AccountingSettingsService
{
    public function __construct(
        private readonly SettingsService $settings,
        private readonly AccountingAccountCatalog $catalog,
        private readonly LedgerDeliveryService $delivery,
    ) {}

    /**
     * Switching the integration on with no go-live day makes today the go-live day, so reconciliation knows
     * which cash movements Business is owed, including any made while it is later switched off.
     *
     * @param array{enabled: bool, base_url: string|null, live_from: string|null} $settings
     * @param list<AccountPick> $picks
     *
     * @throws ValidationException When a picked account can't be confirmed with Business
     */
    public function save(array $settings, array $picks): void
    {
        if ($settings['enabled'] && $settings['live_from'] === null) {
            $settings['live_from'] = today()->toDateString();
        }

        $sameDestination = $this->settings->getAccountingIntegrationSettings()['base_url'] === $settings['base_url'];
        $existing = AccountingAccountMapping::query()->get()->keyBy(fn(AccountingAccountMapping $mapping): string => $this->key($mapping->role->value, $mapping->mappable_type, $mapping->mappable_id));

        $toCheck = [];
        foreach ($picks as $pick) {
            $current = $existing->get($this->key($pick['role']->value, $pick['mappable_type'], $pick['mappable_id']));
            if ($pick['account_id'] !== null && (! $sameDestination || $current?->business_account_id !== $pick['account_id'])) {
                $toCheck[$pick['field']] = $pick['account_id'];
            }
        }

        $confirmed = $this->confirm($settings['base_url'], $toCheck);

        DB::transaction(function () use ($settings, $picks, $existing, $confirmed): void {
            $this->settings->setAccountingIntegrationSettings($settings);

            foreach ($picks as $pick) {
                $current = $existing->get($this->key($pick['role']->value, $pick['mappable_type'], $pick['mappable_id']));

                if ($pick['account_id'] === null) {
                    $current?->delete();
                } elseif (isset($confirmed[$pick['account_id']])) {
                    AccountingAccountMapping::query()->updateOrCreate(
                        ['role' => $pick['role'], 'mappable_type' => $pick['mappable_type'], 'mappable_id' => $pick['mappable_id']],
                        [
                            'business_account_id' => $pick['account_id'],
                            'business_account_code' => $confirmed[$pick['account_id']]['code'],
                            'business_account_name' => $confirmed[$pick['account_id']]['name'],
                        ],
                    );
                }
            }

            $this->sendJournalsWaitingOnAccounts();
        });
    }

    /**
     * @param string|null $baseUrl
     * @param array<string, int> $accountIdsByField
     *
     * @throws ValidationException
     *
     * @return array<int, array{id: int, code: string, name: string}>
     */
    private function confirm(string|null $baseUrl, array $accountIdsByField): array
    {
        if ($accountIdsByField === []) {
            return [];
        }

        if ($baseUrl === null) {
            throw ValidationException::withMessages(['base_url' => __('accounting.settings.base_url_needed_for_accounts')]);
        }

        try {
            $found = $this->catalog->find($baseUrl, array_values($accountIdsByField));
        } catch (RuntimeException $exception) {
            throw ValidationException::withMessages(['base_url' => __('accounting.settings.accounts_unconfirmed', ['reason' => $exception->getMessage()])]);
        }

        $missing = array_filter($accountIdsByField, fn(int $accountId): bool => ! isset($found[$accountId]));
        if ($missing !== []) {
            throw ValidationException::withMessages(array_map(fn(): string => __('accounting.settings.account_unavailable'), $missing));
        }

        return $found;
    }

    /** Journals held for an account that may now be picked go to Business once this save commits. */
    private function sendJournalsWaitingOnAccounts(): void
    {
        LedgerPosting::query()
            ->where('status', LedgerPostingStatus::AwaitingMapping)
            ->whereNull('receipt_id')
            ->each(function (LedgerPosting $posting): void {
                $posting->update(['next_attempt_at' => now()]);
                $this->delivery->dispatch($posting);
            });
    }

    private function key(string $role, string|null $mappableType, int|null $mappableId): string
    {
        return "{$role}|{$mappableType}|{$mappableId}";
    }
}

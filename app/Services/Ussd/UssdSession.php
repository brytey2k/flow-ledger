<?php

declare(strict_types=1);

namespace App\Services\Ussd;

use App\Enums\UssdStep;
use App\Models\Landlord\UssdChannel;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Where a caller is in a USSD session. Kept in the cache between calls and only ever read and written outside a
 * tenant, as tenancy gives each tenant its own cache. It never holds a PIN or an activation code.
 */
final class UssdSession
{
    public const int LIFETIME_SECONDS = 180;

    private const string KEY_PREFIX = 'ussd-session:';

    /**
     * @param string $key
     * @param string $phone the number that started the session
     * @param int|null $logId its row in ussd_session_logs
     * @param UssdStep|null $step
     * @param list<int> $accountIds the accounts in the organisation menu, in order
     * @param int $page the organisation menu's page, from 0
     * @param int|null $accountId the account chosen; the session stays with it
     * @param int|null $activatedAt when the account was activated, once the PIN passed: a new PIN ends the session
     * @param string|null $tenantId its organisation, once known, for counting usage
     * @param string|null $amount the advance being requested, as a two-place decimal string
     * @param string|null $purpose what it is for
     * @param list<int> $itemIds the requests or retirements in the list on screen, in order
     * @param string|null $lastMessage
     * @param bool $isFinished
     */
    public function __construct(
        private readonly string $key,
        public readonly string $phone,
        public int|null $logId = null,
        public UssdStep|null $step = null,
        public array $accountIds = [],
        public int $page = 0,
        public int|null $accountId = null,
        public int|null $activatedAt = null,
        public string|null $tenantId = null,
        public string|null $amount = null,
        public string|null $purpose = null,
        public array $itemIds = [],
        public string|null $lastMessage = null,
        public bool $isFinished = false,
    ) {}

    /** The provider's session ids are its own, so they are only unique within one of our codes. */
    public static function keyFor(UssdChannel $channel, string $sessionId): string
    {
        return self::KEY_PREFIX . "{$channel->id}:" . hash('sha256', $sessionId);
    }

    /** What a request made in this session is stored under: the code's id and the provider's session, hashed. */
    public function id(): string
    {
        return Str::after($this->key, self::KEY_PREFIX);
    }

    public static function find(string $key): self|null
    {
        /** @var array{phone: string, logId: int|null, step: string|null, accountIds: list<int>, page: int, accountId: int|null, activatedAt: int|null, tenantId: string|null, amount: string|null, purpose: string|null, itemIds: list<int>, lastMessage: string|null, isFinished: bool}|null $stored */
        $stored = Cache::get($key);

        return $stored === null ? null : new self(
            key: $key,
            phone: $stored['phone'],
            logId: $stored['logId'],
            step: $stored['step'] === null ? null : UssdStep::from($stored['step']),
            accountIds: $stored['accountIds'],
            page: $stored['page'],
            accountId: $stored['accountId'],
            activatedAt: $stored['activatedAt'],
            tenantId: $stored['tenantId'],
            amount: $stored['amount'],
            purpose: $stored['purpose'],
            itemIds: $stored['itemIds'],
            lastMessage: $stored['lastMessage'],
            isFinished: $stored['isFinished'],
        );
    }

    public function save(): void
    {
        Cache::put($this->key, [
            'phone' => $this->phone,
            'logId' => $this->logId,
            'step' => $this->step?->value,
            'accountIds' => $this->accountIds,
            'page' => $this->page,
            'accountId' => $this->accountId,
            'activatedAt' => $this->activatedAt,
            'tenantId' => $this->tenantId,
            'amount' => $this->amount,
            'purpose' => $this->purpose,
            'itemIds' => $this->itemIds,
            'lastMessage' => $this->lastMessage,
            'isFinished' => $this->isFinished,
        ], self::LIFETIME_SECONDS);
    }
}

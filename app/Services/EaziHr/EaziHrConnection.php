<?php

declare(strict_types=1);

namespace App\Services\EaziHr;

use App\Enums\Tenant\EaziHrSyncState;
use App\Exceptions\EaziHrStaffConflictException;
use App\Models\Tenant\Staff;
use App\Services\SettingsService;

/**
 * The current organisation's link to Eazi HR (Eazi HR's docs/integrations/sibling-apps.md, section 2): its own switch,
 * the state Eazi HR set, and what that means for the staff here.
 */
class EaziHrConnection
{
    public function __construct(private readonly SettingsService $settings) {}

    public function isEnabled(): bool
    {
        return $this->settings->isEaziHrStaffSyncEnabled();
    }

    /** The state that applies: off while the organisation's own switch is off, whatever Eazi HR set. */
    public function state(): EaziHrSyncState
    {
        $sync = $this->settings->getEaziHrStaffSync();

        return $sync['enabled'] ? $sync['state'] : EaziHrSyncState::Off;
    }

    /** Whether Eazi HR keeps the details of the staff it linked: while adopting and syncing. */
    public function managesLinkedStaff(): bool
    {
        return $this->state() !== EaziHrSyncState::Off;
    }

    /** Whether staff are hired in Eazi HR rather than here. */
    public function hiresInEaziHr(): bool
    {
        return $this->state() === EaziHrSyncState::Syncing;
    }

    /** Current staff Eazi HR has neither linked nor been told to leave out: they keep an organisation from syncing. */
    public function unlinkedStaffCount(): int
    {
        return Staff::query()->whereNull('eazi_hr_id')->where('eazi_hr_kept_out', false)->count();
    }

    /**
     * Moves the link to the state Eazi HR asks for, as the state the organisation sees and its time.
     *
     * @param EaziHrSyncState $to
     *
     * @throws EaziHrStaffConflictException `invalid_transition`, or `import_required` while staff are still unlinked
     *
     * @return array{state: EaziHrSyncState, changed_at: string|null}
     */
    public function moveTo(EaziHrSyncState $to): array
    {
        $sync = $this->settings->getEaziHrStaffSync();
        if ($sync['state'] === $to) {
            return ['state' => $to, 'changed_at' => $sync['changed_at']];
        }

        if (! $sync['state']->canMoveTo($to)) {
            throw new EaziHrStaffConflictException('invalid_transition', "The link to Eazi HR cannot go from {$sync['state']->value} to {$to->value}.");
        }

        if ($to === EaziHrSyncState::Syncing && ($unlinked = $this->unlinkedStaffCount()) > 0) {
            throw new EaziHrStaffConflictException('import_required', "{$unlinked} staff member(s) here are neither linked to Eazi HR nor kept out: import them first.");
        }

        $changedAt = now()->toIso8601String();
        $this->settings->setEaziHrSyncState($to, $changedAt);

        return ['state' => $to, 'changed_at' => $changedAt];
    }
}

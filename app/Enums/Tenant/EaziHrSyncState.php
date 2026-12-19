<?php

declare(strict_types=1);

namespace App\Enums\Tenant;

/**
 * How far an organisation's link to Eazi HR has come (Eazi HR's docs/integrations/sibling-apps.md, section 2). Eazi HR
 * sets it; the organisation's own switch (Settings → Eazi HR) is its consent.
 */
enum EaziHrSyncState: string
{
    /** Flow Ledger owns its staff; Eazi HR sends and reads nothing. */
    case Off = 'off';

    /** Eazi HR reads the staff list once to import it, then sends everyone; Flow Ledger still adds staff. */
    case Adopting = 'adopting';

    /** Eazi HR owns its fields of every linked staff member, and hiring happens there. */
    case Syncing = 'syncing';

    /** Whether Eazi HR may move from this state to the other. Setting the current state again is always allowed. */
    public function canMoveTo(self $to): bool
    {
        return $this === $to || match ($this) {
            self::Off => true,
            self::Adopting => true,
            self::Syncing => $to === self::Off,
        };
    }
}

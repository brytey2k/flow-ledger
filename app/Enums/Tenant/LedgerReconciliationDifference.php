<?php

declare(strict_types=1);

namespace App\Enums\Tenant;

/** A way flow-ledger and Business disagree about a month. */
enum LedgerReconciliationDifference: string
{
    /** A cash movement on or after go-live with no journal, usually made while the integration was off. */
    case NeverSent = 'never_sent';

    /** flow-ledger holds Business's receipt for the journal, but Business doesn't list it. */
    case MissingInBusiness = 'missing_in_business';

    /** Business lists a journal from flow-ledger that flow-ledger has no record of. */
    case UnknownToFlowLedger = 'unknown_to_flow_ledger';

    /** Both sides hold the journal, with a different currency or total. */
    case AmountsDiffer = 'amounts_differ';

    /** The month's posted total in one currency differs from Business's ledger (when Business can't say per account). */
    case LedgerTotalsDiffer = 'ledger_totals_differ';

    /** The debits or credits flow-ledger posted to one Business account differ from what Business's ledger holds. */
    case AccountTotalsDiffer = 'account_totals_differ';
}

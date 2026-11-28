<?php

declare(strict_types=1);

namespace App\Enums\Tenant;

/**
 * The part a ledger account plays in flow-ledger's journals. Each role resolves to one Business ledger account:
 * branch cash per branch, expense per cost code, and the rest once per tenant.
 */
enum LedgerAccountRole: string
{
    /** A branch's petty cash. */
    case BranchCash = 'branch_cash';

    /** What was spent, by cost code. */
    case Expense = 'expense';

    /** Spending on an item whose cost code has since been deleted. */
    case UncodedExpense = 'uncoded_expense';

    /** Cash advanced to staff and not yet accounted for by a retirement. */
    case StaffAdvances = 'staff_advances';

    /** Cash received into a cashbook from a bank or elsewhere; finance records the other side in Business. */
    case CashClearing = 'cash_clearing';
}

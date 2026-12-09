<?php

declare(strict_types=1);

namespace App\Enums;

enum TenantDataTool: string
{
    case ClearPaymentRequests = 'clear-payment-requests';
    case ClearRetirements = 'clear-retirements';
    case ClearCashbook = 'clear-cashbook';
    case ResetInFlightWorkflows = 'reset-in-flight-workflows';
    case ClearActivityLog = 'clear-activity-log';
    case RecalculateCashbookBalances = 'recalculate-cashbook-balances';
    case ExportData = 'export-tenant-data';

    public function label(): string
    {
        return __("landlord.data_tools.tools.{$this->value}.label");
    }

    public function description(): string
    {
        return __("landlord.data_tools.tools.{$this->value}.description");
    }

    public function isDestructive(): bool
    {
        return ! in_array($this, [self::RecalculateCashbookBalances, self::ExportData], true);
    }

    /**
     * Tools that delete cash movements outright. Their journals in the general ledger would be left behind, so
     * they are refused while a tenant posts to Business.
     */
    public function rewritesCashHistory(): bool
    {
        return in_array($this, [self::ClearPaymentRequests, self::ClearRetirements, self::ClearCashbook], true);
    }

    public function supportsStatusFilter(): bool
    {
        return in_array($this, [self::ClearPaymentRequests, self::ClearRetirements], true);
    }

    public function supportsKeepDrafts(): bool
    {
        return $this->supportsStatusFilter();
    }

    public function supportsDateRange(): bool
    {
        return $this->isDestructive();
    }

    /** @return list<string> */
    public function statusOptions(): array
    {
        return match ($this) {
            self::ClearPaymentRequests => ['draft', 'in_workflow', 'approved', 'disbursed', 'retired', 'cancelled', 'denied', 'sent_back'],
            self::ClearRetirements => ['draft', 'in_workflow', 'approved', 'settled', 'cancelled', 'sent_back'],
            default => [],
        };
    }
}

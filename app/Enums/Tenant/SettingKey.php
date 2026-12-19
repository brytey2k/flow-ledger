<?php

declare(strict_types=1);

namespace App\Enums\Tenant;

enum SettingKey: string
{
    case LogoLight = 'logo';
    case LogoDark = 'logo_dark';
    case LogoSmall = 'logo_small';
    case DefaultAdvanceCostCode = 'default_advance_cost_code';
    case RequireExpenseSourceDocuments = 'require_expense_source_documents';
    case RequireRetirementSourceDocuments = 'require_retirement_source_documents';
    case RetirementReminders = 'retirement_reminders';
    case SsoDefaultBranch = 'sso_default_branch';
    case SsoStaffRole = 'sso_staff_role';
    case AccountingIntegration = 'accounting_integration';
    case AccountingChangesCursor = 'accounting_changes_cursor';
    case RequireTwoStep = 'require_two_step';
    case UssdMaximumAmount = 'ussd_maximum_amount';
    case EaziHrStaffSync = 'eazi_hr_staff_sync';
}

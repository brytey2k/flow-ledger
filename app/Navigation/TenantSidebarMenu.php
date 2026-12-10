<?php

declare(strict_types=1);

namespace App\Navigation;

use App\Enums\Tenant\PermissionKey as P;
use App\Models\Tenant\User;
use App\Services\AccountingIntegrationService;
use App\Services\EaziHrIntegrationService;

/**
 * The staff sidebar of a tenant: what a user sees is decided by their permissions, and the accounting links by
 * whether the accounting and eazi-hr integrations are offered. Drawn by React (the `shell.menu` shared prop).
 */
final readonly class TenantSidebarMenu
{
    public function __construct(
        private MenuBuilder $menu,
        private AccountingIntegrationService $accountingIntegration,
        private EaziHrIntegrationService $eaziHrIntegration,
    ) {}

    /**
     * @param User $user
     *
     * @return list<NavSection>
     */
    public function for(User $user): array
    {
        $can = static fn(P $permission): bool => $user->can($permission->value);
        $accountingOffered = $this->accountingIntegration->isOffered();
        $eaziHrOffered = $this->eaziHrIntegration->isOffered();
        $m = $this->menu;

        return $m->menu([
            $m->section(null, [
                $m->link(__('navigation.dashboard'), 'dashboard', NavIcon::LayoutGrid),
            ]),

            $m->section(__('navigation.sections.requests'), [
                $m->link(__('navigation.payment_requests'), 'payment-requests.index', NavIcon::Wallet, $can(P::AccessPaymentRequests)),
                $m->link(__('navigation.retirements'), 'retirement-requests.index', NavIcon::FileArrowLeft, $can(P::AccessRetirementRequests)),
            ]),

            $m->section(__('navigation.sections.finance'), [
                $m->link(__('navigation.disbursements'), 'disbursements.index', NavIcon::BuildingBank, $can(P::DisburseRequests)),
                $m->link(__('navigation.cashbook'), 'cashbook.branches', NavIcon::Calculator, $can(P::AccessCashbook), activeOn: ['cashbook.*']),
                $m->link(__('navigation.ledger_postings'), 'ledger-postings.index', NavIcon::Book, $accountingOffered && $can(P::ViewLedgerPostings)),
                $m->link(__('navigation.approvals'), 'approvals.index', NavIcon::ShieldCheck, $can(P::ApproveRequests)),
            ]),

            $m->section(__('navigation.sections.reports'), [
                $m->link(__('navigation.reports'), 'reports.index', NavIcon::ChartLine, $can(P::AccessReports)),
            ]),

            $m->section(__('navigation.sections.organisation'), [
                $m->link(__('navigation.levels'), 'levels.index', NavIcon::LayoutGrid, $can(P::AccessLevels)),
                $m->link(__('navigation.branches'), 'branches.index', NavIcon::Briefcase, $can(P::AccessBranches)),
                $m->link(__('navigation.departments'), 'departments.index', NavIcon::UsersGroup, $can(P::AccessDepartments)),
                $m->link(__('navigation.cost_codes'), 'cost-codes.index', NavIcon::BookFilled, $can(P::AccessCostCodes)),
                $m->link(__('navigation.positions'), 'positions.index', NavIcon::Briefcase, $can(P::AccessPositions)),
                $m->link(__('navigation.staff'), 'staff.index', NavIcon::UsersGroup, $can(P::AccessStaff)),
            ]),

            $m->section(__('navigation.sections.settings'), [
                $m->link(__('navigation.users'), 'users.index', NavIcon::Users, $can(P::AccessUsers)),
                $m->link(__('navigation.roles'), 'roles.index', NavIcon::ShieldCheck, $can(P::AccessRoles)),
                $m->link(__('navigation.currencies'), 'currencies.index', NavIcon::BuildingBank, $can(P::AccessCurrencies)),
                $m->link(__('navigation.cash_balance_thresholds'), 'cash-balance-thresholds.index', NavIcon::BuildingBank, $can(P::AccessSettings)),
                $m->link(
                    __('navigation.accounting_integration'),
                    'accounting-integration.edit',
                    NavIcon::PlugConnected,
                    $accountingOffered && $can(P::ManageAccountingIntegration),
                    activeOn: ['accounting-integration.*'],
                ),
                $m->link(
                    __('navigation.eazi_hr_integration'),
                    'eazi-hr-integration.edit',
                    NavIcon::PlugConnected,
                    $eaziHrOffered && $can(P::ManageEaziHrIntegration),
                    activeOn: ['eazi-hr-integration.*'],
                ),
                $m->link(__('navigation.settings'), 'settings.index', NavIcon::Settings, $can(P::AccessSettings)),
                $m->link(__('navigation.workflows'), 'workflow-templates.index', NavIcon::ArrowsExchange, $can(P::AccessWorkflowTemplates)),
                $m->link(__('navigation.activity_log'), 'activity-log.index', NavIcon::Clock, $can(P::AccessActivityLog)),
            ]),
        ]);
    }
}

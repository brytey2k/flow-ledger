<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Tenant;

use App\Enums\Tenant\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Http\Inertia\Data\OptionData;
use App\Http\Inertia\Data\PaginationData;
use App\Http\Inertia\Data\Tenant\Reports\AuditTrailProps;
use App\Http\Inertia\Data\Tenant\Reports\AuditTrailRowData;
use App\Http\Inertia\Data\Tenant\Reports\BreakdownProps;
use App\Http\Inertia\Data\Tenant\Reports\BreakdownRowData;
use App\Http\Inertia\Data\Tenant\Reports\CashCountReportProps;
use App\Http\Inertia\Data\Tenant\Reports\CashCountReportRowData;
use App\Http\Inertia\Data\Tenant\Reports\CashPositionCashbookData;
use App\Http\Inertia\Data\Tenant\Reports\CashPositionProps;
use App\Http\Inertia\Data\Tenant\Reports\DeniedCancelledBranchData;
use App\Http\Inertia\Data\Tenant\Reports\DeniedCancelledProps;
use App\Http\Inertia\Data\Tenant\Reports\DeniedCancelledRowData;
use App\Http\Inertia\Data\Tenant\Reports\DisbursementRegisterProps;
use App\Http\Inertia\Data\Tenant\Reports\DisbursementRegisterRowData;
use App\Http\Inertia\Data\Tenant\Reports\ExpenditureSummaryProps;
use App\Http\Inertia\Data\Tenant\Reports\OutstandingAdvanceRowData;
use App\Http\Inertia\Data\Tenant\Reports\OutstandingAdvancesProps;
use App\Http\Inertia\Data\Tenant\Reports\PendingRequestsAgingProps;
use App\Http\Inertia\Data\Tenant\Reports\PendingStageRowData;
use App\Http\Inertia\Data\Tenant\Reports\ReportAgingBucketData;
use App\Http\Inertia\Data\Tenant\Reports\ReportSpendRowData;
use App\Http\Inertia\Data\Tenant\Reports\RequestsByStatusProps;
use App\Http\Inertia\Data\Tenant\Reports\RequestStatusRowData;
use App\Http\Inertia\Data\Tenant\Reports\RetirementReminderRowData;
use App\Http\Inertia\Data\Tenant\Reports\RetirementRemindersProps;
use App\Http\Inertia\Data\Tenant\Reports\RetirementVarianceProps;
use App\Http\Inertia\Data\Tenant\Reports\RetirementVarianceRowData;
use App\Http\Inertia\Data\Tenant\Reports\SendBackRateProps;
use App\Http\Inertia\Data\Tenant\Reports\SendBackRateRowData;
use App\Http\Inertia\Data\Tenant\Reports\SpendTrendMonthData;
use App\Http\Inertia\Data\Tenant\Reports\SpendTrendProps;
use App\Http\Inertia\Data\Tenant\Reports\StageTurnaroundData;
use App\Http\Inertia\Data\Tenant\Reports\StageTurnaroundProps;
use App\Http\Inertia\Data\Tenant\Reports\TopSpendersProps;
use App\Http\Inertia\Data\Tenant\Reports\WorkflowSlaProps;
use App\Http\Inertia\Data\Tenant\Reports\WorkflowSlaRowData;
use App\Models\Tenant\Branch;
use App\Models\Tenant\CashCount;
use App\Models\Tenant\PaymentRequest;
use App\Models\Tenant\User;
use App\Models\Tenant\WorkflowAction;
use App\Services\BranchScopeService;
use App\Services\ReportService;
use App\Services\RetirementReminderService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class ReportsController extends Controller
{
    /** The groupings Expenditure Summary offers; anything else is grouped by department, as the query does. */
    private const array EXPENDITURE_GROUPS = ['department', 'branch', 'cost_code'];

    /** The aging buckets of Outstanding Advances, keyed by the label ReportService gives them. */
    private const array ADVANCE_BUCKETS = ['0–30 days' => '0_30', '31–60 days' => '31_60', '61+ days' => '61_plus'];

    /** The aging buckets of Pending Requests Aging, keyed by the label ReportService gives them. */
    private const array PENDING_BUCKETS = ['0–3 days' => '0_3', '4–7 days' => '4_7', '8–14 days' => '8_14', '15+ days' => '15_plus'];

    public function __construct(
        private readonly ReportService $reports,
        private readonly RetirementReminderService $retirementReminders,
        private readonly BranchScopeService $branchScope,
    ) {}

    public function index(): Response
    {
        return Inertia::render('Tenant/Reports/Index');
    }

    public function expenditureSummary(Request $request): Response
    {
        $groupBy = $this->stringInput($request, 'group_by', 'department');
        if (! in_array($groupBy, self::EXPENDITURE_GROUPS, true)) {
            $groupBy = 'department';
        }

        $report = $this->reports->expenditureSummary(
            $this->allowedBranchIds($request),
            $this->dateInput($request, 'date_from', now()->startOfMonth()->toDateString()),
            $this->dateInput($request, 'date_to', now()->toDateString()),
            $groupBy,
            $this->nullableStringInput($request, 'type'),
        );
        $breakdownKey = match ($groupBy) {
            'branch' => 'branch_id',
            'cost_code' => 'cost_code_id',
            default => 'department_id',
        };

        return Inertia::render('Tenant/Reports/ExpenditureSummary', new ExpenditureSummaryProps(
            dateFrom: $report['dateFrom'],
            dateTo: $report['dateTo'],
            groupBy: $groupBy,
            type: $report['type'],
            rows: $this->spendRows($report['rows'], $report['grandTotal'], $groupBy, $breakdownKey, $report['dateFrom'], $report['dateTo'], $report['type']),
            totalCount: $this->sumInt($report['rows'], 'count'),
            grandTotal: number_format($report['grandTotal'], 2),
        ));
    }

    public function outstandingAdvances(Request $request): Response
    {
        $report = $this->reports->outstandingAdvances($this->allowedBranchIds($request), $this->nullableBranchIdInput($request));

        $buckets = [];
        foreach (self::ADVANCE_BUCKETS as $label => $key) {
            $inBucket = $report['advances']->where('bucket', $label);
            $buckets[] = new ReportAgingBucketData(
                key: $key,
                count: $inBucket->count(),
                total: number_format((float) $inBucket->sum(fn(array $row): float => (float) $row['request']->total_amount), 2),
            );
        }

        return Inertia::render('Tenant/Reports/OutstandingAdvances', new OutstandingAdvancesProps(
            branches: $this->branchOptions($report['branches']),
            branchId: $this->stringOrNull($report['branchId']),
            buckets: $buckets,
            advances: array_values($report['advances']->map(fn(array $row): OutstandingAdvanceRowData => OutstandingAdvanceRowData::fromRow(
                $row['request'],
                $row['days'],
                self::ADVANCE_BUCKETS[$row['bucket']] ?? '61_plus',
            ))->all()),
        ));
    }

    public function cashPosition(Request $request): Response
    {
        $report = $this->reports->cashPosition(
            $this->allowedBranchIds($request),
            $this->dateInput($request, 'date_from', now()->startOfMonth()->toDateString()),
            $this->dateInput($request, 'date_to', now()->toDateString()),
        );
        $period = ['date_from' => $report['dateFrom'], 'date_to' => $report['dateTo']];

        return Inertia::render('Tenant/Reports/CashPosition', new CashPositionProps(
            dateFrom: $report['dateFrom'],
            dateTo: $report['dateTo'],
            cashbooks: array_values($report['cashbooks']->map(function (array $row) use ($period): CashPositionCashbookData {
                $cashbook = $row['cashbook'];
                /** @var Branch|null $branch soft-deleted branches load as null */
                $branch = $cashbook->branch;
                $currency = $cashbook->currency;

                return new CashPositionCashbookData(
                    id: $cashbook->id,
                    branchName: $branch?->name,
                    currencyCode: $currency->short_name ?? '',
                    currencySymbol: $currency->symbol ?? '',
                    currentBalance: number_format($row['current_balance'], 2),
                    approvedAwaitingRelease: number_format($row['approved_awaiting_release'], 2),
                    availableUncommittedCash: number_format($row['available_uncommitted_cash'], 2),
                    isOverCommitted: $row['available_uncommitted_cash'] < 0,
                    periodReceipts: number_format($row['period_receipts'], 2),
                    periodPayments: number_format($row['period_payments'], 2),
                    entryCount: $row['entry_count'],
                    entriesUrl: $branch !== null ? route('cashbook.index', $branch) . '?' . http_build_query($period) : null,
                );
            })->all()),
        ));
    }

    public function disbursementRegister(Request $request): Response
    {
        $report = $this->reports->disbursementRegister(
            $this->allowedBranchIds($request),
            $this->dateInput($request, 'date_from', now()->startOfMonth()->toDateString()),
            $this->dateInput($request, 'date_to', now()->toDateString()),
            $this->nullableBranchIdInput($request),
            $this->nullableStringInput($request, 'method'),
        );
        $disbursements = $report['disbursements'];

        return Inertia::render('Tenant/Reports/DisbursementRegister', new DisbursementRegisterProps(
            dateFrom: $report['dateFrom'],
            dateTo: $report['dateTo'],
            branches: $this->branchOptions($report['branches']),
            branchId: $this->stringOrNull($report['branchId']),
            method: $report['method'],
            methods: array_map(fn(PaymentMethod $method): string => $method->value, PaymentMethod::cases()),
            disbursements: array_values(array_map(
                fn(PaymentRequest $paymentRequest): DisbursementRegisterRowData => DisbursementRegisterRowData::fromModel($paymentRequest),
                $disbursements->items(),
            )),
            pagination: PaginationData::fromPaginator($disbursements),
        ));
    }

    public function approvalTurnaround(Request $request): Response
    {
        $report = $this->reports->approvalTurnaround(
            $this->allowedBranchIds($request),
            $this->dateInput($request, 'date_from', now()->startOfMonth()->toDateString()),
            $this->dateInput($request, 'date_to', now()->toDateString()),
        );

        return Inertia::render('Tenant/Reports/ApprovalTurnaround', $this->stageTurnaroundProps($report));
    }

    public function pendingRequestsAging(Request $request): Response
    {
        $report = $this->reports->pendingRequestsAging($this->allowedBranchIds($request));

        $buckets = [];
        foreach (self::PENDING_BUCKETS as $label => $key) {
            $count = $report['bucketCounts']->get($label, 0);
            $buckets[] = new ReportAgingBucketData(key: $key, count: $count, total: null);
        }

        return Inertia::render('Tenant/Reports/PendingRequestsAging', new PendingRequestsAgingProps(
            buckets: $buckets,
            stages: array_values($report['activeStages']->map(fn(array $row): PendingStageRowData => PendingStageRowData::fromRow(
                $row['stage'],
                $row['days'],
                self::PENDING_BUCKETS[$row['bucket']] ?? '15_plus',
            ))->all()),
        ));
    }

    public function sendBackRate(Request $request): Response
    {
        $report = $this->reports->sendBackRate(
            $this->allowedBranchIds($request),
            $this->dateInput($request, 'date_from', now()->startOfMonth()->toDateString()),
            $this->dateInput($request, 'date_to', now()->toDateString()),
        );

        return Inertia::render('Tenant/Reports/SendBackRate', new SendBackRateProps(
            dateFrom: $report['dateFrom'],
            dateTo: $report['dateTo'],
            rows: array_values($report['rows']->map(fn(array $row): SendBackRateRowData => new SendBackRateRowData(
                approverName: $row['user']?->name,
                totalActions: $row['total_actions'],
                sentBackCount: $row['sent_back_count'],
                rate: $row['rate'],
            ))->all()),
        ));
    }

    public function auditTrail(Request $request): Response
    {
        $report = $this->reports->auditTrail(
            $this->allowedBranchIds($request),
            $this->dateInput($request, 'date_from', now()->startOfMonth()->toDateString()),
            $this->dateInput($request, 'date_to', now()->toDateString()),
            $this->nullableStringInput($request, 'action'),
        );
        $actions = $report['actions'];

        return Inertia::render('Tenant/Reports/AuditTrail', new AuditTrailProps(
            dateFrom: $report['dateFrom'],
            dateTo: $report['dateTo'],
            action: $report['action'],
            actionTypes: array_keys($report['actionTypes']),
            actions: array_values(array_map(
                fn(WorkflowAction $action): AuditTrailRowData => AuditTrailRowData::fromModel($action),
                $actions->items(),
            )),
            pagination: PaginationData::fromPaginator($actions),
        ));
    }

    public function requestsByStatus(Request $request): Response
    {
        $report = $this->reports->requestsByStatus(
            $this->allowedBranchIds($request),
            $this->dateInput($request, 'date_from', now()->startOfYear()->toDateString()),
            $this->dateInput($request, 'date_to', now()->toDateString()),
        );
        $paymentTotal = (int) $report['paymentTotal'];
        $retirementTotal = (int) $report['retirementTotal'];

        $statusRows = fn(Collection $statuses, int $total, bool $linked): array => array_values($statuses->map(
            function (mixed $row) use ($total, $linked, $report): RequestStatusRowData {
                $status = $this->attributeString($row, 'status');
                $count = (int) $this->attributeFloat($row, 'count');

                return new RequestStatusRowData(
                    status: $status,
                    count: $count,
                    percent: $total > 0 ? round(($count / $total) * 100, 1) : 0.0,
                    total: number_format($this->attributeFloat($row, 'total'), 2),
                    breakdownUrl: $linked ? route('reports.breakdown', array_filter([
                        'statuses' => $status,
                        'date_field' => 'created_at',
                        'date_from' => $report['dateFrom'],
                        'date_to' => $report['dateTo'],
                        'title' => __('reports.requests_by_status.breakdown_title', ['status' => $this->statusLabel($status)]),
                    ])) : null,
                );
            },
        )->all());

        return Inertia::render('Tenant/Reports/RequestsByStatus', new RequestsByStatusProps(
            dateFrom: $report['dateFrom'],
            dateTo: $report['dateTo'],
            paymentStatuses: $statusRows($report['paymentStatuses'], $paymentTotal, true),
            retirementStatuses: $statusRows($report['retirementStatuses'], $retirementTotal, false),
            paymentTotal: $paymentTotal,
            paymentTotalValue: number_format($this->sumFloat($report['paymentStatuses'], 'total'), 2),
            retirementTotal: $retirementTotal,
            retirementTotalValue: number_format($this->sumFloat($report['retirementStatuses'], 'total'), 2),
        ));
    }

    public function retirementVariance(Request $request): Response
    {
        $report = $this->reports->retirementVariance(
            $this->allowedBranchIds($request),
            $this->dateInput($request, 'date_from', now()->startOfMonth()->toDateString()),
            $this->dateInput($request, 'date_to', now()->toDateString()),
            $this->nullableBranchIdInput($request),
        );
        $net = $report['totalDisbursed'] - $report['totalExpended'];

        return Inertia::render('Tenant/Reports/RetirementVariance', new RetirementVarianceProps(
            dateFrom: $report['dateFrom'],
            dateTo: $report['dateTo'],
            branches: $this->branchOptions($report['branches']),
            branchId: $this->stringOrNull($report['branchId']),
            rows: array_values($report['rows']->map(function (mixed $row): RetirementVarianceRowData {
                $disbursed = $this->attributeFloat($row, 'disbursed_amount');
                $expended = $this->attributeFloat($row, 'total_amount_expended');
                $variance = $disbursed - $expended;
                $approvedAt = $this->attributeNullableString($row, 'approved_at');

                return new RetirementVarianceRowData(
                    paymentRequestId: (int) $this->attributeFloat($row, 'payment_request_id'),
                    staffName: $this->attributeNullableString($row, 'staff_name'),
                    branchName: $this->attributeNullableString($row, 'branch_name'),
                    currencyCode: $this->attributeNullableString($row, 'currency_code'),
                    disbursed: number_format($disbursed, 2),
                    expended: number_format($expended, 2),
                    variance: $this->signed($variance),
                    varianceSign: $variance <=> 0,
                    differenceType: $this->attributeNullableString($row, 'difference_type'),
                    approvedAt: $approvedAt !== null ? CarbonImmutable::parse($approvedAt) : null,
                );
            })->all()),
            totalDisbursed: number_format($report['totalDisbursed'], 2),
            totalExpended: number_format($report['totalExpended'], 2),
            netDifference: $this->signed($net),
            netSign: $net <=> 0,
        ));
    }

    public function deniedCancelledAnalysis(Request $request): Response
    {
        $report = $this->reports->deniedCancelledAnalysis(
            $this->allowedBranchIds($request),
            $this->dateInput($request, 'date_from', now()->startOfMonth()->toDateString()),
            $this->dateInput($request, 'date_to', now()->toDateString()),
            $this->nullableBranchIdInput($request),
            $this->nullableStringInput($request, 'type'),
        );

        $groups = [];
        foreach ($report['byBranch'] as $branchName => $branchRows) {
            $groups[] = new DeniedCancelledBranchData(
                branchName: (string) $branchName,
                rows: array_values(collect($branchRows instanceof Collection ? $branchRows : [])->map(function (mixed $row) use ($branchName, $report): DeniedCancelledRowData {
                    $type = $this->attributeString($row, 'type');
                    $status = $this->attributeString($row, 'status');

                    return new DeniedCancelledRowData(
                        type: $type,
                        status: $status,
                        count: (int) $this->attributeFloat($row, 'count'),
                        total: number_format($this->attributeFloat($row, 'total'), 2),
                        breakdownUrl: route('reports.breakdown', array_filter([
                            'statuses' => $status,
                            'date_field' => 'updated_at',
                            'branch_id' => $this->attributeNullableString($row, 'branch_id'),
                            'type' => $type,
                            'date_from' => $report['dateFrom'],
                            'date_to' => $report['dateTo'],
                            'title' => __('reports.denied_cancelled.breakdown_title', [
                                'branch' => (string) $branchName,
                                'type' => $this->typeLabel($type),
                                'status' => $this->statusLabel($status),
                            ]),
                        ])),
                    );
                })->all()),
            );
        }

        return Inertia::render('Tenant/Reports/DeniedCancelled', new DeniedCancelledProps(
            dateFrom: $report['dateFrom'],
            dateTo: $report['dateTo'],
            branches: $this->branchOptions($report['branches']),
            branchId: $this->stringOrNull($report['branchId']),
            type: $report['type'],
            deniedCount: $report['deniedCount'],
            cancelledCount: $report['cancelledCount'],
            groups: $groups,
            groupCount: $report['rows']->count(),
            totalCount: $this->sumInt($report['rows'], 'count'),
            totalValue: number_format($this->sumFloat($report['rows'], 'total'), 2),
        ));
    }

    public function retirementTurnaround(Request $request): Response
    {
        $report = $this->reports->retirementTurnaround(
            $this->allowedBranchIds($request),
            $this->dateInput($request, 'date_from', now()->startOfMonth()->toDateString()),
            $this->dateInput($request, 'date_to', now()->toDateString()),
        );

        return Inertia::render('Tenant/Reports/RetirementTurnaround', $this->stageTurnaroundProps($report));
    }

    public function workflowSla(Request $request): Response
    {
        $report = $this->reports->workflowSla(
            $this->allowedBranchIds($request),
            $this->integerInput($request, 'sla_days', 3),
            $this->dateInput($request, 'date_from', now()->startOfMonth()->toDateString()),
            $this->dateInput($request, 'date_to', now()->toDateString()),
            $this->nullableStringInput($request, 'type'),
        );

        return Inertia::render('Tenant/Reports/WorkflowSla', new WorkflowSlaProps(
            dateFrom: $report['dateFrom'],
            dateTo: $report['dateTo'],
            slaDays: $report['slaDays'],
            type: $report['type'],
            complianceRate: $report['complianceRate'],
            avgDays: $report['avgDays'],
            total: $report['total'],
            compliantCount: $report['compliantCount'],
            requests: array_values($report['requests']->map(
                fn(array $row): WorkflowSlaRowData => WorkflowSlaRowData::fromRow($row['request'], $row['days'], $row['compliant']),
            )->all()),
        ));
    }

    public function spendTrend(Request $request): Response
    {
        $report = $this->reports->spendTrend(
            $this->allowedBranchIds($request),
            $this->integerInput($request, 'year', now()->year),
            $this->nullableStringInput($request, 'type'),
        );
        $year = $report['year'];
        $maxTotal = (float) $report['rows']->max(fn(PaymentRequest $row): float => $this->attributeFloat($row, 'total'));
        if ($maxTotal == 0.0) {
            $maxTotal = 1.0;
        }

        return Inertia::render('Tenant/Reports/SpendTrend', new SpendTrendProps(
            year: $year,
            years: array_values($report['years']->all()),
            type: $report['type'],
            months: array_values($report['rows']->map(function (PaymentRequest $row) use ($year, $maxTotal): SpendTrendMonthData {
                $total = $this->attributeFloat($row, 'total');
                $month = CarbonImmutable::create($year, (int) $this->attributeFloat($row, 'month_num'), 1);

                return new SpendTrendMonthData(
                    monthLabel: $this->attributeString($row, 'month_label'),
                    count: (int) $this->attributeFloat($row, 'count'),
                    total: number_format($total, 2),
                    chartTotal: round($total, 2),
                    barPercent: $maxTotal > 0 ? (int) round(($total / $maxTotal) * 100) : 0,
                    drillUrl: route('reports.disbursement-register', [
                        'date_from' => $month?->toDateString(),
                        'date_to' => $month?->endOfMonth()->toDateString(),
                    ]),
                );
            })->all()),
            yearCount: $this->sumInt($report['rows'], 'count'),
            yearTotal: number_format($this->sumFloat($report['rows'], 'total'), 2),
        ));
    }

    public function topSpenders(Request $request): Response
    {
        $groupBy = $this->stringInput($request, 'group_by', 'staff') === 'department' ? 'department' : 'staff';

        $report = $this->reports->topSpenders(
            $this->allowedBranchIds($request),
            $this->dateInput($request, 'date_from', now()->startOfMonth()->toDateString()),
            $this->dateInput($request, 'date_to', now()->toDateString()),
            $groupBy,
            $this->nullableStringInput($request, 'type'),
        );
        $grandTotal = $this->sumFloat($report['rows'], 'total');

        return Inertia::render('Tenant/Reports/TopSpenders', new TopSpendersProps(
            dateFrom: $report['dateFrom'],
            dateTo: $report['dateTo'],
            groupBy: $groupBy,
            type: $report['type'],
            rows: $this->spendRows(
                $report['rows'],
                $grandTotal,
                $groupBy,
                $groupBy === 'department' ? 'department_id' : 'staff_id',
                $report['dateFrom'],
                $report['dateTo'],
                $report['type'],
            ),
            totalCount: $this->sumInt($report['rows'], 'count'),
            grandTotal: number_format($grandTotal, 2),
        ));
    }

    public function retirementReminders(Request $request): Response
    {
        $report = $this->retirementReminders->getReport(
            $this->allowedBranchIds($request),
            $this->dateInput($request, 'date_from', now()->startOfMonth()->toDateString()),
            $this->dateInput($request, 'date_to', now()->toDateString()),
            $this->nullableBranchIdInput($request),
        );
        /** @var Collection<int, object> $rows */
        $rows = $report['rows'];

        return Inertia::render('Tenant/Reports/RetirementReminders', new RetirementRemindersProps(
            dateFrom: $report['dateFrom'],
            dateTo: $report['dateTo'],
            branches: $this->branchOptions($report['branches']),
            branchId: $this->stringOrNull($report['branchId']),
            rows: array_values($rows->map(function (mixed $row): RetirementReminderRowData {
                $disbursedAt = $this->attributeNullableString($row, 'disbursed_at');
                $lastReminder = $this->attributeNullableString($row, 'last_reminder_date');
                $disbursed = $disbursedAt !== null ? CarbonImmutable::parse($disbursedAt) : null;

                return new RetirementReminderRowData(
                    paymentRequestId: (int) $this->attributeFloat($row, 'payment_request_id'),
                    staffName: $this->attributeNullableString($row, 'staff_name'),
                    branchName: $this->attributeNullableString($row, 'branch_name'),
                    amount: number_format($this->attributeFloat($row, 'total_amount'), 2),
                    disbursedAt: $disbursed,
                    daysOverdue: $disbursed !== null ? (int) $disbursed->diffInDays(now()) : 0,
                    reminderCount: (int) $this->attributeFloat($row, 'reminder_count'),
                    lastReminderDate: $lastReminder !== null ? CarbonImmutable::parse($lastReminder) : null,
                );
            })->all()),
            totalReminders: $this->sumInt($rows, 'reminder_count'),
            totalOutstanding: number_format($this->sumFloat($rows, 'total_amount'), 2),
        ));
    }

    public function paymentRequestBreakdown(Request $request): Response
    {
        $rawStatuses = $this->stringInput($request, 'statuses', 'disbursed');
        $statuses = array_values(array_filter(explode(',', $rawStatuses)));

        $allowedDateFields = ['disbursed_at', 'created_at', 'updated_at', 'approved_at'];
        $dateField = $this->stringInput($request, 'date_field', 'disbursed_at');
        if (! in_array($dateField, $allowedDateFields, true)) {
            $dateField = 'disbursed_at';
        }

        $report = $this->reports->paymentRequestBreakdown(
            $this->allowedBranchIds($request),
            $statuses ?: ['disbursed'],
            $dateField,
            $this->dateInput($request, 'date_from', now()->startOfMonth()->toDateString()),
            $this->dateInput($request, 'date_to', now()->toDateString()),
            $this->nullableBranchIdInput($request),
            $this->nullableIntInput($request, 'staff_id'),
            $this->nullableIntInput($request, 'department_id'),
            $this->nullableIntInput($request, 'cost_code_id'),
            $this->nullableStringInput($request, 'type'),
            $this->stringInput($request, 'title', __('reports.breakdown.default_title')),
        );
        $rows = $report['rows'];

        return Inertia::render('Tenant/Reports/Breakdown', new BreakdownProps(
            title: $report['title'],
            dateFrom: $report['dateFrom'],
            dateTo: $report['dateTo'],
            rows: array_values(array_map(
                fn(PaymentRequest $paymentRequest): BreakdownRowData => BreakdownRowData::fromModel($paymentRequest),
                $rows->items(),
            )),
            pagination: PaginationData::fromPaginator($rows),
        ));
    }

    public function cashCountReport(Request $request): Response
    {
        $report = $this->reports->cashCountReport(
            $this->allowedBranchIds($request),
            $this->dateInput($request, 'date_from', now()->startOfMonth()->toDateString()),
            $this->dateInput($request, 'date_to', now()->toDateString()),
            $this->nullableBranchIdInput($request),
        );

        return Inertia::render('Tenant/Reports/CashCount', new CashCountReportProps(
            dateFrom: $report['dateFrom'],
            dateTo: $report['dateTo'],
            branches: $this->branchOptions($report['branches']),
            branchId: $this->stringOrNull($report['branchId']),
            rows: array_values($report['rows']->map(fn(CashCount $count): CashCountReportRowData => CashCountReportRowData::fromModel($count))->all()),
            totalCounts: $report['totalCounts'],
            withDiscrepancy: $report['withDiscrepancy'],
            netDifference: (float) $report['netDifference'],
            netDifferenceFormatted: number_format((float) $report['netDifference'], 2),
        ));
    }

    /**
     * @param array{stages: Collection<int, array{stage_name: string, count: int, approved: int, sent_back: int, avg_hours: float, min_hours: float, max_hours: float}>, dateFrom: string, dateTo: string} $report
     */
    private function stageTurnaroundProps(array $report): StageTurnaroundProps
    {
        return new StageTurnaroundProps(
            dateFrom: $report['dateFrom'],
            dateTo: $report['dateTo'],
            stages: array_values($report['stages']->map(fn(array $stage): StageTurnaroundData => StageTurnaroundData::fromReport($stage))->all()),
        );
    }

    /**
     * The rows of a spend report, each linking to the breakdown of its group's disbursed requests.
     *
     * @param Collection<int, \stdClass> $rows
     * @param float $grandTotal
     * @param string $groupBy
     * @param string $breakdownKey
     * @param string $dateFrom
     * @param string $dateTo
     * @param string|null $type
     *
     * @return list<ReportSpendRowData>
     */
    private function spendRows(
        Collection $rows,
        float $grandTotal,
        string $groupBy,
        string $breakdownKey,
        string $dateFrom,
        string $dateTo,
        string|null $type,
    ): array {
        $groupLabel = __('reports.group_labels.' . $groupBy);

        return array_values($rows->map(function (mixed $row) use ($grandTotal, $groupLabel, $breakdownKey, $dateFrom, $dateTo, $type): ReportSpendRowData {
            $label = $this->attributeString($row, 'label');
            $total = $this->attributeFloat($row, 'total');

            return new ReportSpendRowData(
                label: $label,
                count: (int) $this->attributeFloat($row, 'count'),
                total: number_format($total, 2),
                percent: $grandTotal > 0 ? round(($total / $grandTotal) * 100, 1) : 0.0,
                breakdownUrl: route('reports.breakdown', array_filter([
                    'statuses' => 'disbursed',
                    'date_field' => 'disbursed_at',
                    $breakdownKey => $this->attributeNullableString($row, 'group_id'),
                    'date_from' => $dateFrom,
                    'date_to' => $dateTo,
                    'type' => $type,
                    'title' => $groupLabel . ': ' . $label,
                ], fn(mixed $value): bool => $value !== null && $value !== '')),
            );
        })->all());
    }

    /**
     * @param Request $request
     *
     * @return array<int, int>
     */
    private function allowedBranchIds(Request $request): array
    {
        /** @var User $user */
        $user = $request->user();

        return $this->branchScope->allowedBranchIds($user);
    }

    /**
     * @param Collection<int, string> $branches names keyed by id
     *
     * @return list<OptionData>
     */
    private function branchOptions(Collection $branches): array
    {
        return array_values($branches->map(fn(string $name, int $id): OptionData => new OptionData(value: (string) $id, label: $name))->all());
    }

    /**
     * A status as the reports label it: its translation, else the status in words ("in_workflow" → "In Workflow").
     *
     * @param string $status
     */
    private function statusLabel(string $status): string
    {
        $key = 'reports.statuses.' . $status;
        $label = __($key);

        return is_string($label) && $label !== $key ? $label : ucwords(str_replace('_', ' ', $status));
    }

    private function typeLabel(string $type): string
    {
        $key = 'reports.types.' . $type;
        $label = __($key);

        return is_string($label) && $label !== $key ? $label : ucfirst($type);
    }

    /**
     * A sum of money with a "+" when it is not negative, as the variance columns show it.
     *
     * @param float $value
     */
    private function signed(float $value): string
    {
        return ($value >= 0 ? '+' : '') . number_format($value, 2);
    }

    /**
     * @param iterable<mixed> $rows
     * @param string $attribute
     */
    private function sumFloat(iterable $rows, string $attribute): float
    {
        $sum = 0.0;
        foreach ($rows as $row) {
            $sum += $this->attributeFloat($row, $attribute);
        }

        return $sum;
    }

    /**
     * @param iterable<mixed> $rows
     * @param string $attribute
     */
    private function sumInt(iterable $rows, string $attribute): int
    {
        $sum = 0;
        foreach ($rows as $row) {
            $sum += (int) $this->attributeFloat($row, $attribute);
        }

        return $sum;
    }

    /**
     * A column of a query row (a model or a plain row object) as a number; 0 when it is missing or not numeric.
     *
     * @param mixed $row
     * @param string $attribute
     */
    private function attributeFloat(mixed $row, string $attribute): float
    {
        $value = $this->attribute($row, $attribute);

        return is_numeric($value) ? (float) $value : 0.0;
    }

    private function attributeString(mixed $row, string $attribute): string
    {
        return $this->attributeNullableString($row, $attribute) ?? '';
    }

    private function attributeNullableString(mixed $row, string $attribute): string|null
    {
        $value = $this->attribute($row, $attribute);

        return is_scalar($value) ? (string) $value : null;
    }

    private function attribute(mixed $row, string $attribute): mixed
    {
        if ($row instanceof Model) {
            return $row->getAttribute($attribute);
        }

        if (is_array($row)) {
            return $row[$attribute] ?? null;
        }

        return is_object($row) ? ($row->{$attribute} ?? null) : null;
    }

    private function stringOrNull(int|string|null $value): string|null
    {
        return $value === null ? null : (string) $value;
    }

    private function dateInput(Request $request, string $key, string $default): string
    {
        return $request->string($key, $default)->toString();
    }

    private function stringInput(Request $request, string $key, string $default): string
    {
        return $request->string($key, $default)->toString();
    }

    private function nullableStringInput(Request $request, string $key): string|null
    {
        if (! $request->filled($key)) {
            return null;
        }

        return $request->string($key)->toString();
    }

    private function nullableBranchIdInput(Request $request): string|null
    {
        if (! $request->filled('branch_id')) {
            return null;
        }

        return $request->string('branch_id')->toString();
    }

    private function nullableIntInput(Request $request, string $key): int|null
    {
        if (! $request->filled($key)) {
            return null;
        }

        return (int) $request->integer($key);
    }

    private function integerInput(Request $request, string $key, int $default): int
    {
        return (int) $request->integer($key, $default);
    }
}

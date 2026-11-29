@extends('tenant.layouts.base')

@php
    use App\Enums\Tenant\LedgerReconciliationStatus;
    use App\Enums\Tenant\PermissionKey;
    use App\Models\Tenant\LedgerReconciliation;

    $money = fn(?string $amount): string => $amount === null ? '—' : number_format((float) $amount, 2);
    $amount = fn(?string $currency, ?string $value): string => $value === null ? '—' : trim($currency . ' ' . $money($value));
    $monthLabel = $month->translatedFormat('F Y');
@endphp

@section('content')
<div class="sgh-container-fixed">
    <div class="flex flex-wrap items-center justify-between gap-5 pb-7.5 lg:items-end">
        <div class="flex flex-col justify-center gap-2">
            <h1 class="text-xl font-medium leading-none text-mono">{{ __('accounting.reconciliation.title') }}</h1>
            <div class="flex items-center gap-2 text-sm font-normal text-secondary-foreground">
                {{ __('accounting.reconciliation.subtitle') }}
            </div>
        </div>
        <div class="flex items-center gap-2.5">
            <a href="{{ route('ledger-postings.index') }}" class="sgh-btn sgh-btn-outline">
                <x-tabler-list-details />
                {{ __('accounting.postings.title') }}
            </a>
            @can(PermissionKey::ManageAccountingIntegration->value)
                <form method="POST" action="{{ route('ledger-postings.reconcile') }}">
                    @csrf
                    <input type="hidden" name="month" value="{{ $month->format('Y-m') }}">
                    <button type="submit" class="sgh-btn sgh-btn-primary" @disabled(! $isActive || ! $hasQueueWorker)>
                        <x-tabler-refresh />
                        {{ __('accounting.reconciliation.reconcile_now') }}
                    </button>
                </form>
            @endcan
        </div>
    </div>
</div>

<div class="sgh-container-fixed">
    <form method="GET" action="{{ route('ledger-postings.reconciliation') }}" class="mb-5 flex flex-wrap items-end gap-2.5">
        <div class="flex flex-col gap-1">
            <label for="month" class="sgh-form-label">{{ __('accounting.reconciliation.month') }}</label>
            <select id="month" name="month" class="sgh-select min-w-[200px]" onchange="this.form.submit()">
                @foreach($months as $option)
                    <option value="{{ $option->format('Y-m') }}" @selected($option->equalTo($month))>{{ $option->translatedFormat('F Y') }}</option>
                @endforeach
            </select>
        </div>
        <noscript><button type="submit" class="sgh-btn sgh-btn-outline">{{ __('accounting.reconciliation.show') }}</button></noscript>
    </form>

    @php
        [$tone, $message] = match (true) {
            ! $isActive => ['warning', __('accounting.reconciliation.not_active')],
            $reconciliation === null => ['info', __('accounting.reconciliation.not_run', ['month' => $monthLabel])],
            $reconciliation->status === LedgerReconciliationStatus::Failed => ['danger', $reconciliation->error],
            $reconciliation->status === LedgerReconciliationStatus::Matched => ['success', __('accounting.reconciliation.matched', ['month' => $monthLabel])],
            default => ['warning', trans_choice('accounting.reconciliation.differences_found', $reconciliation->difference_count, ['count' => $reconciliation->difference_count, 'month' => $monthLabel])],
        };
    @endphp
    <div class="sgh-alert sgh-alert-light sgh-alert-{{ $tone }} mb-5">
        <span class="sgh-alert-icon"><x-tabler-info-square-rounded-filled class="text-xl" /></span>
        <div class="sgh-alert-content">
            <div class="sgh-alert-description">
                {{ $message }}
                @if($reconciliation !== null)
                    <span class="text-muted-foreground">{{ __('accounting.reconciliation.ran_at', ['time' => $reconciliation->ran_at->diffForHumans()]) }}</span>
                @endif
            </div>
        </div>
    </div>

    @if($reconciliation !== null && $reconciliation->status !== LedgerReconciliationStatus::Failed)
        <div class="sgh-card sgh-card-grid mb-5">
            <div class="sgh-card-header">
                <h3 class="sgh-card-title">{{ __('accounting.reconciliation.totals_card') }}</h3>
            </div>
            <div class="sgh-card-table">
                <div class="sgh-scrollable-x-auto">
                    <table class="sgh-table sgh-table-border">
                        <thead>
                            <tr>
                                <th class="min-w-[90px]"><span class="sgh-table-col"><span class="sgh-table-col-label">{{ __('accounting.reconciliation.columns.currency') }}</span></span></th>
                                <th class="min-w-[150px] text-end"><span class="sgh-table-col"><span class="sgh-table-col-label">{{ __('accounting.reconciliation.columns.flow_ledger') }}</span></span></th>
                                <th class="min-w-[150px] text-end"><span class="sgh-table-col"><span class="sgh-table-col-label">{{ __('accounting.reconciliation.columns.business_received') }}</span></span></th>
                                <th class="min-w-[150px] text-end"><span class="sgh-table-col"><span class="sgh-table-col-label">{{ __('accounting.reconciliation.columns.posted') }}</span></span></th>
                                <th class="min-w-[150px] text-end"><span class="sgh-table-col"><span class="sgh-table-col-label">{{ __('accounting.reconciliation.columns.business_ledger') }}</span></span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($reconciliation->totals as $currency => $totals)
                                <tr>
                                    <td><span class="text-sm font-medium text-mono">{{ $currency }}</span></td>
                                    <td class="whitespace-nowrap text-end text-sm">{{ $money($totals['total']) }} <span class="text-muted-foreground">({{ $totals['journals'] }})</span></td>
                                    <td class="whitespace-nowrap text-end text-sm">{{ $money($totals['business_total']) }} <span class="text-muted-foreground">({{ $totals['business_journals'] }})</span></td>
                                    <td class="whitespace-nowrap text-end text-sm">{{ $money($totals['posted_total']) }}</td>
                                    <td class="whitespace-nowrap text-end text-sm font-medium {{ bccomp($totals['posted_total'], $totals['business_ledger_total'] ?? '0.00', 2) === 0 ? 'text-success' : 'text-destructive' }}">{{ $money($totals['business_ledger_total'] ?? '0.00') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-sm text-muted-foreground">{{ __('accounting.reconciliation.no_journals') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="sgh-card-footer flex flex-wrap gap-x-6 gap-y-1 text-xs text-muted-foreground">
                <span>{{ trans_choice('accounting.reconciliation.corrected', $reconciliation->corrected_count, ['count' => $reconciliation->corrected_count]) }}</span>
                <span>{{ trans_choice('accounting.reconciliation.unsent', $reconciliation->unsent_count, ['count' => $reconciliation->unsent_count]) }}</span>
            </div>
        </div>

        @if($reconciliation->account_totals !== [])
            <div class="sgh-card sgh-card-grid mb-5">
                <div class="sgh-card-header">
                    <h3 class="sgh-card-title">{{ __('accounting.reconciliation.accounts_card') }}</h3>
                </div>
                <div class="sgh-card-table">
                    <div class="sgh-scrollable-x-auto">
                        <table class="sgh-table sgh-table-border">
                            <thead>
                                <tr>
                                    <th class="min-w-[240px]"><span class="sgh-table-col"><span class="sgh-table-col-label">{{ __('accounting.reconciliation.columns.account') }}</span></span></th>
                                    <th class="min-w-[90px]"><span class="sgh-table-col"><span class="sgh-table-col-label">{{ __('accounting.reconciliation.columns.currency') }}</span></span></th>
                                    <th class="min-w-[140px] text-end"><span class="sgh-table-col"><span class="sgh-table-col-label">{{ __('accounting.reconciliation.columns.debits_flow_ledger') }}</span></span></th>
                                    <th class="min-w-[140px] text-end"><span class="sgh-table-col"><span class="sgh-table-col-label">{{ __('accounting.reconciliation.columns.debits_business') }}</span></span></th>
                                    <th class="min-w-[140px] text-end"><span class="sgh-table-col"><span class="sgh-table-col-label">{{ __('accounting.reconciliation.columns.credits_flow_ledger') }}</span></span></th>
                                    <th class="min-w-[140px] text-end"><span class="sgh-table-col"><span class="sgh-table-col-label">{{ __('accounting.reconciliation.columns.credits_business') }}</span></span></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($reconciliation->account_totals as $account)
                                    @php($agreement = LedgerReconciliation::accountAgrees($account) ? 'text-success' : 'text-destructive')
                                    <tr>
                                        <td><span class="text-sm font-medium text-mono">{{ $account['account'] }}</span></td>
                                        <td><span class="text-sm">{{ $account['currency'] }}</span></td>
                                        <td class="whitespace-nowrap text-end text-sm">{{ $money($account['debit_total']) }}</td>
                                        <td class="whitespace-nowrap text-end text-sm font-medium {{ $agreement }}">{{ $money($account['business_debit_total']) }}</td>
                                        <td class="whitespace-nowrap text-end text-sm">{{ $money($account['credit_total']) }}</td>
                                        <td class="whitespace-nowrap text-end text-sm font-medium {{ $agreement }}">{{ $money($account['business_credit_total']) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="sgh-card-footer text-xs text-muted-foreground">{{ __('accounting.reconciliation.accounts_hint') }}</div>
            </div>
        @endif

        @if($reconciliation->differences !== [])
            <div class="sgh-card sgh-card-grid">
                <div class="sgh-card-header">
                    <h3 class="sgh-card-title">{{ __('accounting.reconciliation.differences_card') }}</h3>
                    <span class="sgh-badge sgh-badge-sm sgh-badge-outline">{{ $reconciliation->difference_count }}</span>
                </div>
                <div class="sgh-card-table">
                    <div class="sgh-scrollable-x-auto">
                        <table class="sgh-table sgh-table-border">
                            <thead>
                                <tr>
                                    <th class="min-w-[190px]"><span class="sgh-table-col"><span class="sgh-table-col-label">{{ __('accounting.reconciliation.columns.difference') }}</span></span></th>
                                    <th class="min-w-[110px]"><span class="sgh-table-col"><span class="sgh-table-col-label">{{ __('accounting.postings.columns.date') }}</span></span></th>
                                    <th class="min-w-[200px]"><span class="sgh-table-col"><span class="sgh-table-col-label">{{ __('accounting.reconciliation.columns.item') }}</span></span></th>
                                    <th class="min-w-[130px] text-end"><span class="sgh-table-col"><span class="sgh-table-col-label">{{ __('accounting.reconciliation.columns.flow_ledger_amount') }}</span></span></th>
                                    <th class="min-w-[130px] text-end"><span class="sgh-table-col"><span class="sgh-table-col-label">{{ __('accounting.reconciliation.columns.business_amount') }}</span></span></th>
                                    <th class="min-w-[260px]"><span class="sgh-table-col"><span class="sgh-table-col-label">{{ __('accounting.reconciliation.columns.next_step') }}</span></span></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($reconciliation->differences as $difference)
                                    @php($entry = $difference['cashbook_entry_id'] !== null ? $entries->get($difference['cashbook_entry_id']) : null)
                                    <tr>
                                        <td><span class="sgh-badge sgh-badge-sm sgh-badge-warning">{{ __('accounting.reconciliation.types.' . $difference['type']) }}</span></td>
                                        <td class="whitespace-nowrap"><span class="text-sm">{{ $difference['date'] !== null ? \Illuminate\Support\Carbon::parse($difference['date'])->format('M d, Y') : '—' }}</span></td>
                                        <td>
                                            @if($entry !== null)
                                                <a href="{{ route('cashbook.index', $entry->cashbook->branch_id) }}" class="sgh-link text-sm">{{ $entry->description }}</a>
                                                @if($entry->reference)<span class="block text-xs text-muted-foreground">{{ $entry->reference }}</span>@endif
                                            @elseif(($difference['account'] ?? null) !== null)
                                                <span class="text-sm font-medium text-mono">{{ $difference['account'] }}</span>
                                            @elseif($difference['posting_id'] !== null)
                                                <a href="{{ route('ledger-postings.index', ['q' => $difference['external_id']]) }}" class="sgh-link text-sm">{{ __('accounting.reconciliation.view_journal') }}</a>
                                            @elseif($difference['external_id'] !== null)
                                                <span class="break-all text-xs text-mono">{{ $difference['external_id'] }}</span>
                                            @else
                                                <span class="text-sm">{{ __('accounting.reconciliation.all_journals') }}</span>
                                            @endif
                                        </td>
                                        <td class="whitespace-nowrap text-end text-sm">{{ $amount($difference['currency'], $difference['flow_ledger_amount']) }}</td>
                                        <td class="whitespace-nowrap text-end text-sm">{{ $amount($difference['currency'], $difference['business_amount']) }}</td>
                                        <td><span class="text-sm text-secondary-foreground">{{ __('accounting.reconciliation.next_steps.' . $difference['type']) }}</span></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                @if($reconciliation->difference_count > count($reconciliation->differences))
                    <div class="sgh-card-footer text-xs text-muted-foreground">
                        {{ __('accounting.reconciliation.more_differences', ['shown' => count($reconciliation->differences), 'count' => $reconciliation->difference_count]) }}
                    </div>
                @endif
            </div>
        @endif
    @endif
</div>
@endsection

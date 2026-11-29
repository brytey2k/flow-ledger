@extends('tenant.layouts.base')

@php
    use App\Enums\Tenant\LedgerPostingKind;
    use App\Enums\Tenant\LedgerPostingStatus;

    $statusBadges = [
        LedgerPostingStatus::AwaitingMapping->value => 'sgh-badge-warning',
        LedgerPostingStatus::Pending->value => 'sgh-badge-outline',
        LedgerPostingStatus::Unprepared->value => 'sgh-badge-danger',
        LedgerPostingStatus::Received->value => 'sgh-badge-primary',
        LedgerPostingStatus::Posted->value => 'sgh-badge-success',
        LedgerPostingStatus::Blocked->value => 'sgh-badge-warning',
        LedgerPostingStatus::Failed->value => 'sgh-badge-danger',
        LedgerPostingStatus::Rejected->value => 'sgh-badge-danger',
        LedgerPostingStatus::Reversed->value => 'sgh-badge-info',
        LedgerPostingStatus::Conflict->value => 'sgh-badge-danger',
        LedgerPostingStatus::Invalid->value => 'sgh-badge-danger',
    ];
    $count = fn(LedgerPostingStatus ...$statuses): int => array_sum(array_map(fn(LedgerPostingStatus $status): int => (int) ($counts[$status->value] ?? 0), $statuses));
    $summary = [
        ['label' => 'awaiting_mapping', 'value' => $count(LedgerPostingStatus::AwaitingMapping), 'icon' => 'tabler-link', 'status' => LedgerPostingStatus::AwaitingMapping->value],
        ['label' => 'stale', 'value' => $stalePending, 'icon' => 'tabler-clock-exclamation', 'status' => LedgerPostingStatus::Pending->value],
        ['label' => 'attention', 'value' => $count(LedgerPostingStatus::Blocked, LedgerPostingStatus::Failed), 'icon' => 'tabler-building-bank', 'status' => LedgerPostingStatus::Blocked->value],
        ['label' => 'review', 'value' => $count(LedgerPostingStatus::Unprepared, LedgerPostingStatus::Conflict, LedgerPostingStatus::Invalid, LedgerPostingStatus::Rejected), 'icon' => 'tabler-alert-triangle', 'status' => ($count(LedgerPostingStatus::Unprepared) > 0 ? LedgerPostingStatus::Unprepared : LedgerPostingStatus::Conflict)->value],
    ];
@endphp

@section('content')
<div class="sgh-container-fixed">
    <div class="flex flex-wrap items-center justify-between gap-5 pb-7.5 lg:items-end">
        <div class="flex flex-col justify-center gap-2">
            <h1 class="text-xl font-medium leading-none text-mono">{{ __('accounting.postings.title') }}</h1>
            <div class="flex items-center gap-2 text-sm font-normal text-secondary-foreground">
                {{ __('accounting.postings.subtitle') }}
            </div>
        </div>
        <div class="flex items-center gap-2.5">
            <a href="{{ route('ledger-postings.reconciliation') }}" class="sgh-btn sgh-btn-outline">
                <x-tabler-scale />
                {{ __('accounting.reconciliation.title') }}
            </a>
            @can(\App\Enums\Tenant\PermissionKey::ManageAccountingIntegration->value)
                <a href="{{ route('accounting-integration.edit') }}" class="sgh-btn sgh-btn-outline">
                    <x-tabler-settings-filled />
                    {{ __('accounting.settings.title') }}
                </a>
            @endcan
        </div>
    </div>
</div>

<div class="sgh-container-fixed">
    @unless($isActive)
        <div class="sgh-alert sgh-alert-light sgh-alert-warning mb-5">
            <span class="sgh-alert-icon"><x-tabler-info-square-rounded-filled class="text-xl" /></span>
            <div class="sgh-alert-content">
                <div class="sgh-alert-description">{{ __('accounting.postings.not_active') }}</div>
            </div>
        </div>
    @endunless

    @if($reconciliationAlert !== null)
        <div class="sgh-alert sgh-alert-light sgh-alert-warning mb-5">
            <span class="sgh-alert-icon"><x-tabler-scale class="text-xl" /></span>
            <div class="sgh-alert-content">
                <div class="sgh-alert-description">
                    {{ __('accounting.reconciliation.banner', ['month' => $reconciliationAlert->period->translatedFormat('F Y')]) }}
                    <a href="{{ route('ledger-postings.reconciliation', ['month' => $reconciliationAlert->period->format('Y-m')]) }}" class="sgh-link">{{ __('accounting.reconciliation.banner_action') }}</a>
                </div>
            </div>
        </div>
    @endif

    <div class="mb-5 grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
        @foreach($summary as $tile)
            <a href="{{ route('ledger-postings.index', ['status' => $tile['status']]) }}" class="sgh-card">
                <div class="sgh-card-content flex flex-col gap-2 p-5">
                    <div class="flex items-center justify-between">
                        <span class="text-sm font-medium text-muted-foreground">{{ __('accounting.postings.summary.' . $tile['label']) }}</span>
                        <x-dynamic-component :component="$tile['icon']" class="text-lg {{ $tile['value'] > 0 ? 'text-warning' : 'text-muted-foreground' }}" />
                    </div>
                    <span class="text-3xl font-semibold text-mono">{{ $tile['value'] }}</span>
                    <span class="text-xs text-muted-foreground">{{ __('accounting.postings.summary.' . $tile['label'] . '_hint') }}</span>
                </div>
            </a>
        @endforeach
    </div>

    <x-index-filters :action="route('ledger-postings.index')" :reset-url="route('ledger-postings.index')" :filters="$filters">
        <div class="flex flex-col gap-1">
            <label for="status" class="sgh-form-label">{{ __('accounting.postings.columns.status') }}</label>
            <select id="status" name="status" class="sgh-select w-full">
                <option value="">{{ __('common.all') }}</option>
                @foreach($statuses as $status)
                    <option value="{{ $status->value }}" @selected(($filters['status'] ?? null) === $status->value)>{{ __('accounting.postings.statuses.' . $status->value) }}</option>
                @endforeach
            </select>
        </div>
    </x-index-filters>

    <div class="sgh-card sgh-card-grid">
        <div class="sgh-card-header">
            <h3 class="sgh-card-title">{{ __('accounting.postings.card') }}</h3>
            <span class="sgh-badge sgh-badge-sm sgh-badge-outline">{{ $postings->total() }}</span>
        </div>

        @if($postings->isEmpty())
            <div class="sgh-card-content flex flex-col items-center justify-center py-12">
                <x-tabler-book class="mb-4 text-6xl text-muted-foreground" />
                <h3 class="mb-2 text-lg font-medium text-foreground">{{ __('accounting.postings.empty.heading') }}</h3>
                <p class="text-sm text-secondary-foreground">{{ __('accounting.postings.empty.subtext') }}</p>
            </div>
        @else
            <div class="sgh-card-table">
                <div class="sgh-scrollable-x-auto border-b border-border">
                    <table class="sgh-table sgh-table-border">
                        <thead>
                            <tr>
                                <th class="min-w-[110px]"><span class="sgh-table-col"><span class="sgh-table-col-label">{{ __('accounting.postings.columns.date') }}</span></span></th>
                                <th class="min-w-[220px]"><span class="sgh-table-col"><span class="sgh-table-col-label">{{ __('accounting.postings.columns.journal') }}</span></span></th>
                                <th class="min-w-[130px]"><span class="sgh-table-col"><span class="sgh-table-col-label">{{ __('accounting.postings.columns.amount') }}</span></span></th>
                                <th class="min-w-[150px]"><span class="sgh-table-col"><span class="sgh-table-col-label">{{ __('accounting.postings.columns.status') }}</span></span></th>
                                <th class="min-w-[120px]"><span class="sgh-table-col"><span class="sgh-table-col-label">{{ __('accounting.postings.columns.business_journal') }}</span></span></th>
                                <th class="min-w-[220px]"><span class="sgh-table-col"><span class="sgh-table-col-label">{{ __('accounting.postings.columns.problem') }}</span></span></th>
                                <th class="min-w-[110px] text-center"><span class="sgh-table-col"><span class="sgh-table-col-label">{{ __('common.columns.actions') }}</span></span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($postings as $posting)
                                <tr>
                                    <td class="whitespace-nowrap"><span class="text-sm text-foreground">{{ \Illuminate\Support\Carbon::parse($posting->source_snapshot['date'])->format('M d, Y') }}</span></td>
                                    <td>
                                        <div class="flex flex-col gap-0.5">
                                            <span class="text-sm font-medium text-mono">{{ $posting->source_snapshot['description'] }}</span>
                                            @if($posting->kind === LedgerPostingKind::Reversal)
                                                <span class="text-xs text-muted-foreground">{{ __('accounting.postings.reversal_of') }}</span>
                                            @elseif($posting->source_snapshot['reference'])
                                                <span class="text-xs text-muted-foreground">{{ $posting->source_snapshot['reference'] }}</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="whitespace-nowrap"><span class="text-sm font-medium text-mono">{{ $posting->status === LedgerPostingStatus::Unprepared ? '—' : $posting->source_snapshot['currency'] . ' ' . number_format((float) $posting->total(), 2) }}</span></td>
                                    <td>
                                        <span class="sgh-badge sgh-badge-sm {{ $statusBadges[$posting->status->value] }}">{{ __('accounting.postings.statuses.' . $posting->status->value) }}</span>
                                    </td>
                                    <td><span class="text-sm text-foreground">{{ $posting->journal_number ?? '—' }}</span></td>
                                    <td>
                                        @if($posting->last_error)
                                            <span class="text-sm text-secondary-foreground">{{ $posting->last_error }}</span>
                                        @else
                                            <span class="text-sm text-muted-foreground">—</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        @can(\App\Enums\Tenant\PermissionKey::ManageAccountingIntegration->value)
                                            @if($isActive && $posting->canBeSentNow())
                                                <form method="POST" action="{{ route('ledger-postings.retry', $posting) }}">
                                                    @csrf
                                                    <button type="submit" class="sgh-btn sgh-btn-sm sgh-btn-outline">
                                                        <x-tabler-send />
                                                        {{ __('accounting.postings.retry') }}
                                                    </button>
                                                </form>
                                            @endif
                                        @endcan
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            @if($postings->hasPages())
                <div class="sgh-card-footer px-5 py-4 lg:px-7.5">
                    {{ $postings->links() }}
                </div>
            @endif
        @endif
    </div>
</div>
@endsection

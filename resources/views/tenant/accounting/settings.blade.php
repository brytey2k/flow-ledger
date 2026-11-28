@extends('tenant.layouts.base')

@section('content')
<div class="sgh-container-fixed">
    <div class="flex flex-wrap items-center justify-between gap-5 pb-7.5 lg:items-end">
        <div class="flex flex-col justify-center gap-2">
            <h1 class="text-xl font-medium leading-none text-mono">{{ __('accounting.settings.title') }}</h1>
            <div class="flex items-center gap-2 text-sm font-normal text-secondary-foreground">
                {{ __('accounting.settings.subtitle') }}
            </div>
        </div>
        <div class="flex items-center gap-2.5">
            @can(\App\Enums\Tenant\PermissionKey::ViewLedgerPostings->value)
                <a href="{{ route('ledger-postings.index') }}" class="sgh-btn sgh-btn-outline">
                    <x-tabler-list-details />
                    {{ __('accounting.settings.view_postings') }}
                </a>
            @endcan
            <form method="POST" action="{{ route('accounting-integration.test') }}">
                @csrf
                <button type="submit" class="sgh-btn sgh-btn-outline">
                    <x-tabler-plug-connected />
                    {{ __('accounting.settings.test') }}
                </button>
            </form>
        </div>
    </div>
</div>

<div class="sgh-container-fixed">
    @if($waitingOnAccounts > 0)
        <div class="sgh-alert sgh-alert-light sgh-alert-warning mb-5">
            <span class="sgh-alert-icon"><x-tabler-info-square-rounded-filled class="text-xl" /></span>
            <div class="sgh-alert-content">
                <div class="sgh-alert-description">{{ trans_choice('accounting.settings.waiting_on_accounts', $waitingOnAccounts, ['count' => $waitingOnAccounts]) }}</div>
            </div>
        </div>
    @endif

    <form method="POST" action="{{ route('accounting-integration.update') }}" class="grid gap-5 lg:gap-7.5"
          data-accounting-settings
          data-account-search-url="{{ route('accounting-integration.accounts') }}"
          data-search-placeholder="{{ __('accounting.settings.search_accounts') }}"
          data-lookup-error="{{ __('accounting.settings.lookup_failed') }}"
          data-destination-changed="{{ __('accounting.settings.destination_changed') }}">
        @csrf
        @method('PUT')

        <p data-account-search-status role="status" aria-live="polite" class="text-sm text-destructive empty:hidden"></p>

        {{-- Connection --}}
        <div class="sgh-card">
            <div class="sgh-card-header">
                <h3 class="sgh-card-title">{{ __('accounting.settings.connection_card') }}</h3>
            </div>
            <div class="sgh-card-content grid gap-5">
                <div class="flex items-start gap-3">
                    <input type="hidden" name="enabled" value="0">
                    <input type="checkbox" id="enabled" name="enabled" value="1" class="mt-1"
                           {{ old('enabled', $settings['enabled']) ? 'checked' : '' }}>
                    <div>
                        <label class="sgh-form-label mb-0" for="enabled">{{ __('accounting.settings.enabled') }}</label>
                        <p class="mt-1 text-xs text-muted-foreground">{{ __('accounting.settings.enabled_hint') }}</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
                    <div>
                        <label class="sgh-form-label mb-2 block" for="base_url">{{ __('accounting.settings.base_url') }}</label>
                        <input id="base_url" name="base_url" type="url" maxlength="2000" class="sgh-input w-full"
                               value="{{ old('base_url', $settings['base_url']) }}" placeholder="https://acme.business.example.com"
                               aria-describedby="base_url_hint"
                               aria-invalid="@error('base_url') true @else false @enderror">
                        <div id="base_url_hint" class="mt-1 text-xs text-muted-foreground">{{ __('accounting.settings.base_url_hint') }}</div>
                        @error('base_url')
                            <p class="mt-1 text-sm text-destructive">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="sgh-form-label mb-2 block" for="resource">{{ __('accounting.settings.resource') }}</label>
                        <input id="resource" type="text" readonly class="sgh-input w-full" value="{{ $resource ?? '' }}" aria-describedby="resource_hint">
                        <div id="resource_hint" class="mt-1 text-xs text-muted-foreground">
                            {{ $resource === null ? __('accounting.settings.resource_missing') : __('accounting.settings.resource_hint') }}
                        </div>
                    </div>

                    <div>
                        <label class="sgh-form-label mb-2 block" for="live_from">{{ __('accounting.settings.live_from') }}</label>
                        <input id="live_from" name="live_from" type="date" class="sgh-input w-full"
                               value="{{ old('live_from', $settings['live_from']) }}" aria-describedby="live_from_hint"
                               aria-invalid="@error('live_from') true @else false @enderror">
                        <div id="live_from_hint" class="mt-1 text-xs text-muted-foreground">{{ __('accounting.settings.live_from_hint') }}</div>
                        @error('live_from')
                            <p class="mt-1 text-sm text-destructive">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>
        </div>

        {{-- Organisation-wide accounts --}}
        <div class="sgh-card">
            <div class="sgh-card-header">
                <h3 class="sgh-card-title">{{ __('accounting.settings.organisation_accounts_card') }}</h3>
            </div>
            <div class="sgh-card-content grid gap-5">
                <p class="text-sm text-secondary-foreground">{{ __('accounting.settings.organisation_accounts_hint') }}</p>
                <div class="grid grid-cols-1 gap-5 lg:grid-cols-3">
                    @foreach($tenantRoles as $role)
                        <div>
                            <label class="sgh-form-label mb-2 block" for="accounts-{{ $role->value }}">{{ __('accounting.settings.roles.' . $role->value) }}</label>
                            @include('tenant.accounting.partials.account-picker', [
                                'field' => 'accounts.' . $role->value,
                                'mapping' => $tenantMappings->get($role->value),
                                'describedBy' => 'hint-' . $role->value,
                            ])
                            <div id="hint-{{ $role->value }}" class="mt-1 text-xs text-muted-foreground">{{ __('accounting.settings.roles.' . $role->value . '_hint') }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Branch cash --}}
        <div class="sgh-card">
            <div class="sgh-card-header">
                <h3 class="sgh-card-title">{{ __('accounting.settings.branch_accounts_card') }}</h3>
            </div>
            <div class="sgh-card-content grid gap-5">
                <p class="text-sm text-secondary-foreground">{{ __('accounting.settings.branch_accounts_hint') }}</p>
                <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
                    @forelse($branches as $branch)
                        <div>
                            <label class="sgh-form-label mb-2 block" for="branch_accounts-{{ $branch->id }}">{{ $branch->name }}</label>
                            @include('tenant.accounting.partials.account-picker', [
                                'field' => 'branch_accounts.' . $branch->id,
                                'mapping' => $branchMappings->get($branch->id),
                            ])
                        </div>
                    @empty
                        <p class="text-sm text-muted-foreground">{{ __('accounting.settings.empty_branches') }}</p>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Expenses by cost code --}}
        <div class="sgh-card">
            <div class="sgh-card-header">
                <h3 class="sgh-card-title">{{ __('accounting.settings.cost_code_accounts_card') }}</h3>
            </div>
            <div class="sgh-card-content grid gap-5">
                <p class="text-sm text-secondary-foreground">{{ __('accounting.settings.cost_code_accounts_hint') }}</p>
                <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
                    @forelse($costCodes as $costCode)
                        <div>
                            <label class="sgh-form-label mb-2 block" for="cost_code_accounts-{{ $costCode->id }}">
                                {{ $costCode->code }} · {{ $costCode->name }}
                                @if($costCode->department)
                                    <span class="text-xs font-normal text-muted-foreground">({{ $costCode->department->name }})</span>
                                @endif
                            </label>
                            @include('tenant.accounting.partials.account-picker', [
                                'field' => 'cost_code_accounts.' . $costCode->id,
                                'mapping' => $costCodeMappings->get($costCode->id),
                            ])
                        </div>
                    @empty
                        <p class="text-sm text-muted-foreground">{{ __('accounting.settings.empty_cost_codes') }}</p>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="flex items-center justify-start gap-2.5">
            <button type="submit" class="sgh-btn sgh-btn-primary">
                <x-tabler-check-filled />
                {{ __('common.save') }}
            </button>
        </div>
    </form>
</div>
@endsection

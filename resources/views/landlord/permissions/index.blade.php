@extends('landlord.layouts.base')

@section('title', 'Permissions')

@section('content')
<div class="sgh-container-fixed">
    <div class="flex flex-wrap items-center justify-between gap-5 pb-7.5">
        <div class="flex flex-col gap-2">
            <h1 class="text-xl font-medium leading-none text-mono">Permissions</h1>
            <p class="text-sm text-secondary-foreground">Every permission the app defines, grouped by area. Tenant roles and users are granted from this list.</p>
        </div>
    </div>
</div>

<div class="sgh-container-fixed" x-data="{ search: '' }">
    <div class="grid gap-5 lg:gap-7.5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <input
                type="search"
                x-model="search"
                class="sgh-input w-full sm:max-w-xs"
                placeholder="Search permissions"
                aria-label="Search permissions"
            />
            <span class="sgh-badge sgh-badge-outline">
                {{ $totalPermissions }} {{ Str::plural('permission', $totalPermissions) }}
            </span>
        </div>

        @foreach($groups as $group)
            @php
                $searchTerms = collect($group['permissions'])
                    ->map(fn($permission) => Str::lower($permission->value))
                    ->all();
            @endphp
            <div class="sgh-card" x-show="search === '' || {{ Js::from($searchTerms) }}.some(term => term.includes(search.toLowerCase()))">
                <div class="sgh-card-header">
                    <h3 class="sgh-card-title">{{ $group['category']->label() }}</h3>
                    <span class="sgh-badge sgh-badge-outline">{{ count($group['permissions']) }}</span>
                </div>
                <div class="sgh-card-table">
                    <table class="sgh-table">
                        <thead>
                            <tr>
                                <th class="min-w-[220px]">Permission</th>
                                <th class="min-w-[220px]">Key</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($group['permissions'] as $permission)
                                <tr x-show="search === '' || {{ Js::from(Str::lower($permission->value)) }}.includes(search.toLowerCase())">
                                    <td class="text-sm text-foreground">{{ ucwords($permission->value) }}</td>
                                    <td><code class="text-xs text-secondary-foreground">{{ $permission->value }}</code></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endforeach
    </div>
</div>
@endsection

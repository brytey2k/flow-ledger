@extends('landlord.layouts.base')

@section('title', __('two_step.title'))

@section('content')
<div class="sgh-container-fixed">
    <div class="flex flex-col justify-center gap-2 pb-7.5">
        <h1 class="text-xl font-medium leading-none text-mono">{{ __('two_step.title') }}</h1>
        <div class="text-sm font-normal text-secondary-foreground">{{ __('two_step.subtitle') }}</div>
    </div>

    @include('auth.mfa.manage')
</div>
@endsection

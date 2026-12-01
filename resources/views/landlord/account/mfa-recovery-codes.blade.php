@extends('landlord.layouts.base')

@section('title', __('two_step.title'))

@section('content')
<div class="sgh-container-fixed">
    <div class="flex flex-col justify-center gap-2 pb-7.5">
        <h1 class="text-xl font-medium leading-none text-mono">{{ __('two_step.title') }}</h1>
    </div>

    @include('auth.mfa.recovery-codes')
</div>
@endsection

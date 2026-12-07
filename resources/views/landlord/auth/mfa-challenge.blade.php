@extends('landlord.layouts.auth')

@section('title', __('two_step.title'))

@section('content')
    @include('auth.mfa.challenge', ['verifyRoute' => 'landlord.mfa.challenge.verify', 'cancelRoute' => 'landlord.mfa.challenge.cancel', 'lostAccessHint' => __('two_step.lost_everything_sys_admin')])
@endsection

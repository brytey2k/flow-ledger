@extends('tenant.layouts.auth')

@section('title', __('two_step.title'))

@section('content')
    @include('auth.mfa.challenge', ['verifyRoute' => 'mfa.challenge.verify', 'cancelRoute' => 'mfa.challenge.cancel', 'lostAccessHint' => __('two_step.lost_everything')])
@endsection

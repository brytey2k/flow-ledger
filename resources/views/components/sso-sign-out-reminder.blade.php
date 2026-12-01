{{--
    After a plain "Sign out" of a single sign-on session: the person is still signed in to their single sign-on
    account (and their other apps), so "Sign in with SSO" would go straight back in. Offers to end that too.
--}}
@if (session(\App\Support\Auth\IdpEndSession::SIGNED_OUT_OF_APP_ONLY))
    <div class="sgh-alert sgh-alert-info mb-5" role="status">
        <x-tabler-info-circle-filled class="size-4 shrink-0" />
        <p>
            {{ __('sso.still_signed_in') }}
            <a class="sgh-link underline" href="{{ \App\Support\Auth\IdpEndSession::url(null) }}">{{ __('sso.sign_out_there_too') }}</a>
        </p>
    </div>
@endif

<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Two-step verification (TOTP authenticator apps)
|--------------------------------------------------------------------------
|
| For password sign-ins made here only. Whoever checked the password handles two-step verification, never both: a
| sign-in made through the IdP gets the IdP's code instead, proven by its ID token's `amr` claim (see
| App\Support\Auth\IdpSignIn). Ported from biz-soft, which modelled it on IAM's implementation: a code works once,
| and every wrong code counts as a failed login for the account (App\Services\LoginAttemptLimiter).
|
*/

return [

    // Codes either side of the current 30-second step that are still accepted, for clock drift.
    'totp_window' => 1,

    // The name shown beside the account in the authenticator app.
    'issuer' => env('MFA_ISSUER', env('APP_NAME', 'Flow Ledger')),

    'recovery_codes' => 8,

    // How long, after the password is accepted, the code may be entered before signing in starts again.
    'challenge_ttl_minutes' => 5,

    // Wrong codes in one sign-in before it starts again.
    'challenge_max_attempts' => 5,

    // Sys-admins can change every organization's workspace: each one must use two-step verification, here or at the IdP.
    // Off only for local development and tests.
    'landlord_required' => (bool) env('LANDLORD_MFA_REQUIRED', ! in_array(env('APP_ENV', 'production'), ['local', 'testing'], true)),

];

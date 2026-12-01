<?php

declare(strict_types=1);

return [
    'errors' => [
        'missing_parameters' => 'Single sign-on did not complete. Please try again.',
        'invalid_state' => 'Your sign-in took too long or was already used. Please try again.',
        'unverified_attempt' => 'This sign-in attempt could not be verified. Please try again.',
        'missing_verifier' => 'Your sign-in took too long. Please try again.',
        'token_exchange_failed' => 'Could not complete sign-in. Please try again.',
        'identity_validation_failed' => 'Your sign-in could not be verified. Please try again.',
        'userinfo_failed' => 'Could not retrieve your account information from your single sign-on provider.',
        'not_authorised' => 'This account is not authorised for platform administration.',
        'email_unverified' => 'Your email address has not been verified with your single sign-on provider.',
        'no_product_access' => 'Your account does not have access to Flow Ledger.',
        'unknown_organization' => 'Your organization is not registered in Flow Ledger.',
        'no_domain' => 'Your organization does not have a configured address in Flow Ledger.',
        'second_step_not_completed' => 'Two-step verification is required, and the code was not entered. Sign in again and enter your code when asked.',
    ],

    'sign_out_everywhere' => 'Sign out of all apps',
    'still_signed_in' => "You're signed out of Flow Ledger, but you're still signed in to your single sign-on account, so signing in again won't ask for your password.",
    'sign_out_there_too' => 'Sign out of that too',
];

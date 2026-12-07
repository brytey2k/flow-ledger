<?php

declare(strict_types=1);

return [
    'title' => 'Two-step verification',
    'subtitle' => 'Protect your account with a code from your phone as well as your password',
    'menu' => 'Two-step verification',

    // The code page of a password sign-in
    'challenge_intro' => 'Enter the 6-digit code from your authenticator app.',
    'challenge_intro_recovery' => 'Enter one of the recovery codes you saved when you set up two-step verification.',
    'code_label' => 'Authentication code',
    'recovery_code_label' => 'Recovery code',
    'recovery_code_once' => 'Each recovery code works once.',
    'verify' => 'Verify',
    'use_recovery_code' => 'Use a recovery code instead',
    'use_app_code' => 'Use the app code instead',
    'lost_everything' => 'Lost your phone and your recovery codes? Ask your organization\'s administrator to reset your two-step verification.',
    'lost_everything_sys_admin' => 'Lost your phone and your recovery codes? Ask someone with access to the server to reset your two-step verification.',
    'cancel' => 'Cancel',
    'sign_in_expired' => 'Your sign-in has expired. Please sign in again.',
    'too_many_attempts' => 'Too many incorrect codes. Please sign in again.',
    'wrong_code' => 'That code is not right, or has already been used. Try the current code from your app.',
    'wrong_recovery_code' => 'That recovery code is not right, or has already been used. Each code works once.',

    // Setting it up
    'setup_title' => 'Set up two-step verification',
    'setup_intro' => 'After your password, you will also enter a code from an authenticator app on your phone, such as Google Authenticator, Microsoft Authenticator or 1Password. Someone who learns your password still cannot sign in.',
    'setup_scan' => 'Scan this code with your authenticator app.',
    'setup_cant_scan' => "Can't scan it? Enter this key in the app instead:",
    'setup_enter_code' => 'Enter the 6-digit code the app shows.',
    'turn_on' => 'Turn on',
    'wrong_setup_code' => 'That code is not right. Enter the 6-digit code your app shows now.',

    // Recovery codes
    'save_codes_title' => 'Save your recovery codes',
    'save_codes_body' => 'If you lose your phone, each of these codes signs you in once in place of an app code. Keep them somewhere safe, such as a password manager. They are shown only now, and any earlier codes no longer work.',
    'codes_saved' => 'I have saved them',

    // Managing it
    'on_title' => 'Two-step verification is on',
    'on_body' => '{1} You enter a code from your authenticator app each time you sign in with your password. You have :count unused recovery code left, for when your phone is not to hand.|[0,*] You enter a code from your authenticator app each time you sign in with your password. You have :count unused recovery codes left, for when your phone is not to hand.',
    'current_code_label' => 'Code from your app, or a recovery code',
    'new_codes' => 'Make new recovery codes',
    'new_codes_hint' => 'New codes replace the old ones, which stop working.',
    'turn_off' => 'Turn off',
    'turned_off' => 'Two-step verification is off.',
    'wrong_code_short' => 'That code is not right, or has already been used.',
    'required_cannot_disable' => 'Two-step verification is required for this account, so it cannot be turned off.',
    'not_while_impersonating' => "Two-step verification can't be changed while impersonating someone.",
    'managed_externally_title' => 'Managed by your single sign-on account',
    'go_to_sso_account' => 'Go to your single sign-on account',
    'managed_externally' => 'You signed in through single sign-on, so your two-step verification is set up and used there. Flow Ledger never asks you for a second code.',

    // Required
    'required_setup_workspace' => 'Your organization requires two-step verification. Set it up to continue.',
    'required_setup_landlord' => 'Set up two-step verification to use the sys-admin console. It is required for every sys-admin.',

    // The users page
    'users' => [
        'card_title' => 'Require two-step verification',
        'required' => 'Required',
        'card_body_password' => 'Everyone must use a code from their phone as well as their password. People who sign in with a password set it up in Flow Ledger the next time they open a page. People who use single sign-on use their single sign-on account\'s two-step verification, and are asked to set it up there if they haven\'t.',
        'card_body_sso' => 'Everyone must use a code from their phone as well as their password. As everyone here signs in through single sign-on, they use their single sign-on account\'s two-step verification, and are asked to set it up there if they haven\'t.',
        'require' => 'Require it',
        'stop_requiring' => 'Stop requiring it',
        'now_required' => 'Two-step verification is now required. Anyone who has not used it to sign in will be asked for a code, or to set it up, before they continue.',
        'no_longer_required' => 'Two-step verification is no longer required. People who set it up keep it.',
        'badge' => 'Two-step on',
        'badge_hint' => 'Signs in with a password and a code from their phone',
        'reset' => 'Reset two-step verification',
        'confirm_reset' => 'Reset this person\'s two-step verification? Do this only once you have confirmed they lost their phone and their recovery codes. They will set it up again when they next sign in.',
        'reset_done' => 'Two-step verification was reset for :name. They can set it up again when they next sign in.',
        'not_on' => ':name does not have two-step verification on.',
        'no_reset_own' => 'Turn your own two-step verification off from your account page.',
        'no_reset_while_impersonating' => 'Two-step verification cannot be reset while impersonating.',
    ],
];

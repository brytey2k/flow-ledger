<?php

declare(strict_types=1);

/*
 * Eazi billing, which decides what each organisation may use in Flow Ledger and pushes it here. Everything is off
 * until BILLING_ENABLED is true: the push endpoint answers 503, and nothing is pulled, reported or applied.
 */
return [
    'enabled' => (bool) env('BILLING_ENABLED', false),

    // Billing's base URL: its API (pulls, counts) and its customer page ({url}/pay).
    'url' => rtrim((string) env('BILLING_URL', ''), '/'),

    // Shared with billing (its BILLING_APP_FLOW_LEDGER_SECRET): signs pushes, pulls, their answers and the counts.
    'secret' => (string) env('BILLING_SECRET', ''),

    // Flow Ledger's IAM product slug, which billing keys it on.
    'product' => 'flow-ledger',

    // A signed request older or newer than this is refused, so a captured one can't be replayed.
    'signature_tolerance_seconds' => 300,

    // The limit billing sells Flow Ledger by: active staff members.
    'staff_limit' => 'staff',
];

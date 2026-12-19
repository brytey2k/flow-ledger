<?php

declare(strict_types=1);

/*
 * Receiving staff records from Eazi HR (its docs/integrations/sibling-apps.md, section 2). Eazi HR sends every
 * organisation's records to this app's central address with one IAM client; the token's `flow-ledger|<IAM tenant>`
 * audience says which organisation a record belongs to, and the organisation must have switched the sync on.
 */
return [
    // The IAM client Eazi HR sends staff records with. Empty refuses every record.
    'client_id' => (string) env('EAZI_HR_CLIENT_ID', ''),

    // Requests a minute from one address, before the token is checked.
    'ip_requests_per_minute' => (int) env('EAZI_HR_IP_REQUESTS_PER_MINUTE', 240),

    // How long an unknown signing key id is remembered, so forged tokens do not each cost a call to IAM.
    'unknown_key_cache_seconds' => 60,
];

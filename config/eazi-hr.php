<?php

declare(strict_types=1);

/*
 * The eazi-hr integration (see docs/integrations/eazi-hr.md). eazi-hr writes staff records to this app with its own
 * IAM client, named per tenant in Settings > eazi-hr Integration. This app sends payroll deduction requests to the
 * eazi-hr address each tenant enters, with one IAM client for every tenant: the token's resource,
 * "{product_slug}|{idp_tenant_id}", picks which eazi-hr organisation a request belongs to.
 */
return [
    // eazi-hr's product slug in IAM, the first half of the token resource.
    'product_slug' => env('EAZI_HR_PRODUCT_SLUG', 'eazi-hr'),

    'token_url' => env('EAZI_HR_TOKEN_URL') ?: rtrim((string) env('SSO_IDP_INTERNAL_URL', env('SSO_IDP_URL', 'http://localhost')), '/') . '/oauth/token',

    // The IAM client eazi-hr has registered as this app's flow-ledger integration.
    'client_id' => env('EAZI_HR_CLIENT_ID') ?: env('SSO_M2M_CLIENT_ID', ''),
    'client_secret' => env('EAZI_HR_CLIENT_SECRET') ?: env('SSO_M2M_CLIENT_SECRET', ''),
    'scope' => env('EAZI_HR_SCOPE', ''),

    // The IAM token is sent to the eazi-hr URL a tenant enters, so only these hosts are accepted.
    'allowed_hosts' => array_values(array_filter(array_map(
        static fn(string $host): string => strtolower(trim($host)),
        explode(',', (string) env('EAZI_HR_ALLOWED_HOSTS', '')),
    ))),
    'allow_insecure_http' => (bool) env('EAZI_HR_ALLOW_INSECURE_HTTP', false),
    'block_private_addresses' => (bool) env('EAZI_HR_BLOCK_PRIVATE_ADDRESSES', true),

    // A key id IAM does not know is remembered this long, so made-up key ids do not each cost a call to IAM.
    'unknown_key_cache_seconds' => (int) env('EAZI_HR_UNKNOWN_KEY_CACHE_SECONDS', 60),

    // Deduction requests are sent by queue workers, and retried with these waits (seconds) when eazi-hr is unreachable.
    'queue_connection' => env('EAZI_HR_QUEUE_CONNECTION', env('QUEUE_CONNECTION', 'database')),
    'queue' => env('EAZI_HR_QUEUE', 'default'),
    'retry_backoff' => [30, 120, 600, 1800],
];

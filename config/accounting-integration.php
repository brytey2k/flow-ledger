<?php

declare(strict_types=1);

/*
 * Posting cash movements to the Business general ledger (see the External Journal API in the Business app).
 * One IAM client serves every tenant: the token's resource, "{product_slug}|{idp_tenant_id}", picks which
 * Business organisation a journal belongs to.
 */
return [
    // Business's product slug in IAM, the first half of the token resource.
    'product_slug' => env('ACCOUNTING_PRODUCT_SLUG', 'biz-soft'),

    'token_url' => env('ACCOUNTING_TOKEN_URL') ?: rtrim((string) env('SSO_IDP_INTERNAL_URL', env('SSO_IDP_URL', 'http://localhost')), '/') . '/oauth/token',

    // The IAM client Business has registered as this app's external journal integration.
    'client_id' => env('ACCOUNTING_CLIENT_ID') ?: env('SSO_M2M_CLIENT_ID', ''),
    'client_secret' => env('ACCOUNTING_CLIENT_SECRET') ?: env('SSO_M2M_CLIENT_SECRET', ''),
    'scope' => env('ACCOUNTING_SCOPE', ''),

    // The IAM token is sent to the Business URL a tenant enters, so only these hosts are accepted.
    'allowed_hosts' => array_values(array_filter(array_map(
        static fn(string $host): string => strtolower(trim($host)),
        explode(',', (string) env('ACCOUNTING_ALLOWED_HOSTS', '')),
    ))),
    'allow_insecure_http' => (bool) env('ACCOUNTING_ALLOW_INSECURE_HTTP', false),
    'block_private_addresses' => (bool) env('ACCOUNTING_BLOCK_PRIVATE_ADDRESSES', true),

    // Journals are sent by queue workers; a sync queue would make every disbursement wait on Business.
    'queue_connection' => env('ACCOUNTING_QUEUE_CONNECTION', env('QUEUE_CONNECTION', 'database')),
    'queue' => env('ACCOUNTING_QUEUE', 'default'),
];

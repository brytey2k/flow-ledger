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

    // Business's central address. Every tenant's journals go there, and Business finds the tenant's organisation
    // from the token resource. Set by the operator, never by a tenant; the IAM token is sent nowhere else.
    'business_url' => rtrim((string) env('ACCOUNTING_BUSINESS_URL', ''), '/'),

    // Journals are sent by queue workers; a sync queue would make every disbursement wait on Business.
    'queue_connection' => env('ACCOUNTING_QUEUE_CONNECTION', env('QUEUE_CONNECTION', 'database')),
    'queue' => env('ACCOUNTING_QUEUE', 'default'),
];

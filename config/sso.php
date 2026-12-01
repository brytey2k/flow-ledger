<?php

declare(strict_types=1);

return [
    // Browser-facing IDP URL (used in authorization redirects and iss claim validation)
    'idp_url' => env('SSO_IDP_URL', 'http://localhost'),

    // Internal IDP URL for server-side HTTP calls (token exchange, userinfo)
    // Use host.docker.internal when the IDP runs in a separate Docker network
    'idp_internal_url' => env('SSO_IDP_INTERNAL_URL', env('SSO_IDP_URL', 'http://localhost')),

    'client_id' => env('SSO_CLIENT_ID'),

    'client_secret' => env('SSO_CLIENT_SECRET'),

    'redirect_uri' => env('SSO_REDIRECT_URI', 'http://flow-ledger.test/auth/sso/callback'),

    'scopes' => ['openid', 'profile', 'email', 'tenant', 'products', 'roles'],

    'jwks_uri' => env('SSO_JWKS_URI', 'http://localhost/.well-known/jwks.json'),

    'product_slug' => env('SSO_PRODUCT_SLUG', 'flow-ledger'),

    // Expected `aud` value on API bearer tokens. The IAM includes every accessible
    // product slug in the access token's `aud`, so set this to this app's product
    // slug (e.g. "flow-ledger") to assert the token was intended for this resource
    // server. Only enforced when set.
    'audience' => env('SSO_AUDIENCE'),

    // M2M client credentials for server-to-server IdP calls
    'm2m_client_id' => env('SSO_M2M_CLIENT_ID'),
    'm2m_client_secret' => env('SSO_M2M_CLIENT_SECRET'),
    'm2m_scope' => env('SSO_M2M_SCOPE', 'login:verify'),
    'm2m_invite_scope' => env('SSO_M2M_INVITE_SCOPE', 'users:invite'),
    // Scope requested when reading the shared application list (apps drawer) from the IdP
    'm2m_apps_scope' => env('SSO_M2M_APPS_SCOPE', 'apps:read'),

    'verify_ssl' => (bool) env('SSO_VERIFY_SSL', true),

    // An ID token signed with a key not yet seen fetches the JWKS again, at most once per this many seconds, so
    // tokens with made-up key ids cannot turn every request into a call to the IdP.
    'jwks_refetch_cooldown_seconds' => (int) env('SSO_JWKS_REFETCH_COOLDOWN_SECONDS', 30),

    // "Sign out of all apps" asks the IdP to send the person back to this app's sign-in page. The IdP only does so
    // for addresses registered on this app's client; turn this off where they are not.
    'post_logout_redirect' => (bool) env('SSO_POST_LOGOUT_REDIRECT', true),
];

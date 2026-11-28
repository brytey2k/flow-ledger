<?php

declare(strict_types=1);

namespace App\Services;

/**
 * The IAM resource that names the current tenant's Business organisation: "{product_slug}|{idp_tenant_id}".
 * Business checks the token carries exactly this, so a token for one organisation can't post to another.
 */
class AccountingTenantResource
{
    public function current(): string|null
    {
        $product = config()->string('accounting-integration.product_slug', '');
        $tenantId = tenant('idp_tenant_id');

        if ((! is_string($tenantId) && ! is_int($tenantId)) || (string) $tenantId === ''
            || preg_match('/\A[^|\s]+\z/', $product) !== 1
            || preg_match('/\A[^|\s]+\z/', (string) $tenantId) !== 1) {
            return null;
        }

        return $product . '|' . $tenantId;
    }
}

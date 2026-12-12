<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Restricts the eazi-hr URL a tenant enters, because an IAM bearer token is sent to it: only an allowed host, over
 * HTTPS, that resolves to a public address.
 */
class EaziHrEndpointGuard extends AccountingEndpointGuard
{
    protected string $config = 'eazi-hr';

    protected string $label = 'eazi-hr';
}

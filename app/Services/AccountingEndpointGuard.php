<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

/**
 * Restricts the Business URL a tenant enters, because the shared IAM bearer token is sent to it: only an
 * allowed host, over HTTPS, that resolves to a public address. Other integrations reuse it with their own
 * configuration and wording.
 */
class AccountingEndpointGuard
{
    /** The configuration file holding allowed_hosts, allow_insecure_http and block_private_addresses. */
    protected string $config = 'accounting-integration';

    /** The application named in the error messages. */
    protected string $label = 'Business';

    public function isAllowed(string $url): bool
    {
        try {
            $this->assertAllowed($url);

            return true;
        } catch (RuntimeException) {
            return false;
        }
    }

    /**
     * @param string $url
     *
     * @throws RuntimeException
     */
    public function assertAllowed(string $url): void
    {
        $parts = parse_url($url);
        if ($parts === false || ! isset($parts['scheme'], $parts['host']) || isset($parts['user']) || isset($parts['pass'])) {
            throw new RuntimeException("The {$this->label} URL is not valid.");
        }

        $scheme = strtolower($parts['scheme']);
        if ($scheme !== 'https' && ! ($scheme === 'http' && config()->boolean("{$this->config}.allow_insecure_http"))) {
            throw new RuntimeException("The {$this->label} URL must use HTTPS.");
        }

        $host = strtolower(trim($parts['host'], '[]'));
        $allowed = config("{$this->config}.allowed_hosts");
        if (! is_array($allowed) || ! in_array($host, $allowed, true)) {
            throw new RuntimeException("The {$this->label} host is not on the allowed list.");
        }

        if (config()->boolean("{$this->config}.block_private_addresses", true)) {
            $this->assertPublicAddress($host);
        }
    }

    private function assertPublicAddress(string $host): void
    {
        $addresses = filter_var($host, FILTER_VALIDATE_IP) !== false ? [$host] : (gethostbynamel($host) ?: []);
        if ($addresses === []) {
            throw new RuntimeException("The {$this->label} host could not be resolved.");
        }

        foreach ($addresses as $address) {
            if (filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                throw new RuntimeException("The {$this->label} host resolves to a private or reserved address.");
            }
        }
    }
}

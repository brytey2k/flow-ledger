<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AddSecurityHeaders
{
    private const HSTS = 'max-age=31536000; includeSubDomains';

    private const PERMISSIONS_POLICY = 'camera=(), microphone=(), geolocation=(), payment=(), usb=()';

    /**
     * Directives that harden framing, plugins and form targets without restricting script or
     * style sources, since the UI relies on inline scripts and third-party font hosting.
     * `%s` is where forms may lead: see formActionSources().
     */
    private const CONTENT_SECURITY_POLICY = "frame-ancestors 'self'; base-uri 'self'; form-action %s; object-src 'none'";

    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        $headers = [
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'SAMEORIGIN',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => self::PERMISSIONS_POLICY,
            'Content-Security-Policy' => sprintf(self::CONTENT_SECURITY_POLICY, $this->formActionSources()),
        ];

        if ($request->isSecure()) {
            $headers['Strict-Transport-Security'] = self::HSTS;
        }

        foreach ($headers as $name => $value) {
            if (! $response->headers->has($name)) {
                $response->headers->set($name, $value);
            }
        }

        return $response;
    }

    /**
     * This site, and the IdP: "Sign out of all apps" is a form that redirects to the IdP's end-session endpoint, and
     * browsers apply form-action to every redirect a form submission follows.
     */
    private function formActionSources(): string
    {
        $idp = parse_url(config()->string('sso.idp_url'));
        $scheme = $idp['scheme'] ?? null;
        $host = $idp['host'] ?? null;

        if (! in_array($scheme, ['http', 'https'], true) || ! is_string($host) || $host === '') {
            return "'self'";
        }

        return "'self' {$scheme}://{$host}" . (isset($idp['port']) ? ":{$idp['port']}" : '');
    }
}

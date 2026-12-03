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

    /** The request attribute holding the extra form-action sources a page asked for: see allowFormsTo(). */
    private const EXTRA_FORM_ACTION_SOURCES = 'security_headers.form_action_sources';

    /**
     * Lets this request's page send forms whose redirects lead to $host, on the port this request came in on, as the
     * console's "Impersonate" does to a workspace's address (which may be a custom domain).
     *
     * @param Request $request
     * @param string $host
     */
    public static function allowFormsTo(Request $request, string $host): void
    {
        $port = $request->getPort();
        $isDefaultPort = in_array($port, [80, 443], true);

        /** @var list<string> $sources */
        $sources = $request->attributes->get(self::EXTRA_FORM_ACTION_SOURCES, []);
        $sources[] = $isDefaultPort ? $host : "{$host}:{$port}";

        $request->attributes->set(self::EXTRA_FORM_ACTION_SOURCES, $sources);
    }

    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        $headers = [
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'SAMEORIGIN',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => self::PERMISSIONS_POLICY,
            'Content-Security-Policy' => sprintf(self::CONTENT_SECURITY_POLICY, $this->formActionSources($request)),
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
     * Where a form, and every redirect its submission follows, may lead (browsers apply form-action to the whole chain):
     *
     * - the central domain: "Exit impersonation" redirects from a workspace back to the console;
     * - the IdP: "Sign out of all apps" redirects to its end-session endpoint;
     * - whatever the page added with allowFormsTo().
     *
     * Hosts without a scheme match the page's own scheme (and its https upgrade).
     *
     * @param Request $request
     */
    private function formActionSources(Request $request): string
    {
        $sources = ["'self'"];

        $centralDomain = config('app.central_url');
        if (is_string($centralDomain) && $centralDomain !== '') {
            $sources[] = $centralDomain;
        }

        $idp = parse_url(config()->string('sso.idp_url'));
        $scheme = $idp['scheme'] ?? null;
        $host = $idp['host'] ?? null;
        if (in_array($scheme, ['http', 'https'], true) && is_string($host) && $host !== '') {
            $sources[] = "{$scheme}://{$host}" . (isset($idp['port']) ? ":{$idp['port']}" : '');
        }

        /** @var list<string> $extraSources */
        $extraSources = $request->attributes->get(self::EXTRA_FORM_ACTION_SOURCES, []);

        return implode(' ', array_unique([...$sources, ...$extraSources]));
    }
}

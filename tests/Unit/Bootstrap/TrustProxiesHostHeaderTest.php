<?php

declare(strict_types=1);
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;

/** @param array<string, string> $headers */
function requestThroughTrustProxies(string $remoteAddress, array $headers): Request
{
    $request = Request::create('http://victim-tenant.flow-ledger.test/login', 'GET', server: ['REMOTE_ADDR' => $remoteAddress]);
    $request->headers->add($headers);

    app(TrustProxies::class)->handle($request, static fn(): null => null);

    return $request;
}

afterEach(function () {
    Request::setTrustedProxies([], -1);
});

test('x forwarded host is not trusted, even from a trusted proxy', function () {
    config(['trustedproxy.proxies' => '203.0.113.1']);

    $request = requestThroughTrustProxies('203.0.113.1', ['X-Forwarded-Host' => 'evil.com', 'X-Forwarded-Proto' => 'https']);

    expect($request->getHost())->toBe('victim-tenant.flow-ledger.test');
});
test('x forwarded proto is trusted from a trusted proxy', function () {
    config(['trustedproxy.proxies' => '203.0.113.1']);

    expect(requestThroughTrustProxies('203.0.113.1', ['X-Forwarded-Proto' => 'https'])->isSecure())->toBeTrue();
});
test('with no trusted proxies, forwarded headers are ignored', function () {
    config(['trustedproxy.proxies' => null]);

    $request = requestThroughTrustProxies('203.0.113.9', ['X-Forwarded-For' => '1.2.3.4', 'X-Forwarded-Proto' => 'https']);

    expect($request->ip())->toBe('203.0.113.9')
        ->and($request->isSecure())->toBeFalse();
});
test('behind a load balancer, the address it adds is used and not the one the client sent', function (string $proxies) {
    config(['trustedproxy.proxies' => $proxies]);

    $request = requestThroughTrustProxies('10.0.0.5', ['X-Forwarded-For' => '1.2.3.4, 203.0.113.9']);

    expect($request->ip())->toBe('203.0.113.9');
})->with([
    'one address' => '10.0.0.5',
    'several, with spaces' => '10.0.0.4, 10.0.0.5',
    'a range' => '10.0.0.0/24',
]);

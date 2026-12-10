<?php

declare(strict_types=1);

uses(Tests\TenantAppTestCase::class);
use App\Features\EaziHrIntegration;
use App\Models\Tenant\Staff;
use App\Services\SettingsService;
use App\Services\SsoClientService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Laravel\Pennant\Feature;
use Lcobucci\JWT\Configuration;
use Lcobucci\JWT\Signer\Key\InMemory;
use Lcobucci\JWT\Signer\Rsa\Sha256;

const EAZI_HR_AUTH_ISSUER = 'https://iam.example.com';
const EAZI_HR_AUTH_CLIENT = 'eazi-hr-client';

beforeEach(function () {
    config(['cache.default' => 'array']);
    Cache::flush();
    config(['sso.idp_url' => EAZI_HR_AUTH_ISSUER, 'sso.product_slug' => 'flow-ledger']);

    $this->idpTenantId = (string) Str::uuid();
    $this->tenant->forceFill(['idp_tenant_id' => $this->idpTenantId])->save();

    $keys = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
    openssl_pkey_export($keys, $privatePem);
    $this->privatePem = $privatePem;
    $details = openssl_pkey_get_details($keys);
    $publicPem = is_array($details) ? (string) $details['key'] : '';

    $sso = Mockery::mock(SsoClientService::class);
    $sso->shouldReceive('getIdpPublicKeyPem')->with('key-1')->andReturn($publicPem);
    $sso->shouldReceive('getIdpPublicKeyPem')->andThrow(new RuntimeException('Unknown signing key.'));
    $this->app->instance(SsoClientService::class, $sso);

    Feature::for($this->tenant)->activate(EaziHrIntegration::class);
    app(SettingsService::class)->setEaziHrIntegrationSettings(['enabled' => true, 'client_id' => EAZI_HR_AUTH_CLIENT, 'base_url' => null]);
});
afterEach(function () {
    Feature::for($this->tenant)->forget(EaziHrIntegration::class);
});

/**
 * An IAM client-credentials token, as IAM issues it to eazi-hr for this tenant unless told otherwise.
 *
 * @param array<string, mixed> $overrides issuer, audience (list), subject, kid, expires (DateTimeImmutable), claims (extra), jti (bool)
 */
function eaziHrAuthToken(array $overrides = []): string
{
    $configuration = Configuration::forAsymmetricSigner(new Sha256(), InMemory::plainText(test()->privatePem), InMemory::plainText('unused'));
    $now = new DateTimeImmutable();
    $subject = $overrides['subject'] ?? EAZI_HR_AUTH_CLIENT;
    $audience = $overrides['audience'] ?? [$subject, 'flow-ledger|' . test()->idpTenantId];

    $builder = $configuration->builder()
        ->withHeader('kid', $overrides['kid'] ?? 'key-1')
        ->issuedBy($overrides['issuer'] ?? EAZI_HR_AUTH_ISSUER)
        ->permittedFor(...$audience)
        ->relatedTo($subject)
        ->issuedAt($now->modify('-1 minute'))
        ->canOnlyBeUsedAfter($now->modify('-1 minute'))
        ->expiresAt($overrides['expires'] ?? $now->modify('+10 minutes'));

    if ($overrides['jti'] ?? true) {
        $builder = $builder->identifiedBy((string) Str::uuid());
    }
    foreach ($overrides['claims'] ?? [] as $name => $value) {
        $builder = $builder->withClaim($name, $value);
    }

    return $builder->getToken($configuration->signer(), $configuration->signingKey())->toString();
}

/** @return array<string, mixed> */
function eaziHrAuthEmployee(): array
{
    return [
        'version' => 1,
        'first_name' => 'Ama',
        'last_name' => 'Mensah',
        'email' => 'ama.auth@example.com',
        'department' => 'Finance',
        'position' => 'Accounts Officer',
        'branch' => null,
        'status' => 'active',
    ];
}

function eaziHrAuthPut(string|null $token): Illuminate\Testing\TestResponse
{
    $headers = $token === null ? [] : ['Authorization' => 'Bearer ' . $token];

    return test()->putJson('/api/v1/integrations/eazi-hr/employees/' . strtolower((string) Str::ulid()), eaziHrAuthEmployee(), $headers);
}

test('a valid client token from the configured client is let in', function () {
    eaziHrAuthPut(eaziHrAuthToken())->assertOk()->assertJsonPath('applied', true);

    expect(Staff::query()->where('email', 'ama.auth@example.com')->exists())->toBeTrue();
});
test('a request without a token is unauthenticated', function () {
    eaziHrAuthPut(null)->assertUnauthorized()->assertHeader('WWW-Authenticate', 'Bearer');
});
test('tokens that are not valid client tokens for this tenant are unauthenticated', function (array $overrides) {
    eaziHrAuthPut(eaziHrAuthToken($overrides))->assertUnauthorized();
})->with([
    'another issuer' => [['issuer' => 'https://evil.example.com']],
    'another tenant' => [['audience' => [EAZI_HR_AUTH_CLIENT, 'flow-ledger|some-other-tenant']]],
    'another product' => [['audience' => [EAZI_HR_AUTH_CLIENT, 'attendance|tenant']]],
    'expired' => [['expires' => new DateTimeImmutable('-1 minute')]],
    'unknown signing key' => [['kid' => 'key-2']],
    'no jti' => [['jti' => false]],
    'a user token with a tenant claim' => [['claims' => ['tenant_id' => 'x']]],
    'a user token with products' => [['claims' => ['products' => ['flow-ledger']]]],
]);
test('a token whose client is not its first audience is unauthenticated', function () {
    eaziHrAuthPut(eaziHrAuthToken(['audience' => ['someone-else', 'flow-ledger|' . $this->idpTenantId]]))->assertUnauthorized();
});
test('a token for another IAM client is forbidden', function () {
    eaziHrAuthPut(eaziHrAuthToken(['subject' => 'some-other-client']))->assertForbidden();
});
test('the integration switched off in the tenant settings is forbidden', function () {
    app(SettingsService::class)->setEaziHrIntegrationSettings(['enabled' => false, 'client_id' => EAZI_HR_AUTH_CLIENT, 'base_url' => null]);

    eaziHrAuthPut(eaziHrAuthToken())->assertForbidden();
});
test('the integration withdrawn by the landlord is forbidden', function () {
    Feature::for($this->tenant)->deactivate(EaziHrIntegration::class);

    eaziHrAuthPut(eaziHrAuthToken())->assertForbidden();

    expect(Staff::query()->where('email', 'ama.auth@example.com')->exists())->toBeFalse();
});
test('a tenant with no client configured lets no client in', function () {
    app(SettingsService::class)->setEaziHrIntegrationSettings(['enabled' => true, 'client_id' => null, 'base_url' => null]);

    eaziHrAuthPut(eaziHrAuthToken())->assertForbidden();
});

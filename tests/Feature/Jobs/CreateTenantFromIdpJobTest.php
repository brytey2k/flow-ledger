<?php

declare(strict_types=1);

uses(Tests\LandlordTestCase::class);
use App\Jobs\CreateTenantFromIdpJob;
use App\Jobs\ReportTenantProvisionedToIdpJob;
use App\Models\Tenant;
use App\Repositories\TenantRepository;
use App\Services\NewTenantSetupService;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;

const IDP_TENANT_ID_CREATE_TENANT_FROM_IDP_JOB = 'iam-tenant-42';
const SUBDOMAIN_CREATE_TENANT_FROM_IDP_JOB = 'acme-idp';
const ENVIRONMENT_KEY_CREATE_TENANT_FROM_IDP_JOB = 'env-key-abc';
beforeEach(function () {
    Queue::fake();
});
test('provisioned tenant of the idp tenant skips creation and reports already exists', function () {
    existingIdpJobTenant('existing-' . Str::random(6), IDP_TENANT_ID_CREATE_TENANT_FROM_IDP_JOB, provisioned: true);

    $service = $this->mock(NewTenantSetupService::class);
    $service->shouldNotReceive('createTenant');
    $service->shouldNotReceive('discardTenant');

    makeJob()->handle($this->app->make(TenantRepository::class), $service);

    Queue::assertPushed(
        ReportTenantProvisionedToIdpJob::class,
        static fn(ReportTenantProvisionedToIdpJob $job): bool => $job->idpTenantId === IDP_TENANT_ID_CREATE_TENANT_FROM_IDP_JOB
            && $job->environmentKey === ENVIRONMENT_KEY_CREATE_TENANT_FROM_IDP_JOB
            && $job->status === 'already_exists',
    );
});
test('subdomain held by another tenant skips creation and reports failed', function () {
    existingIdpJobTenant(SUBDOMAIN_CREATE_TENANT_FROM_IDP_JOB, null, provisioned: true);

    $service = $this->mock(NewTenantSetupService::class);
    $service->shouldNotReceive('createTenant');
    $service->shouldNotReceive('discardTenant');

    makeJob()->handle($this->app->make(TenantRepository::class), $service);

    Queue::assertPushed(
        ReportTenantProvisionedToIdpJob::class,
        static fn(ReportTenantProvisionedToIdpJob $job): bool => $job->status === 'failed'
            && $job->error === CreateTenantFromIdpJob::SUBDOMAIN_TAKEN_ERROR,
    );
});
test('half-provisioned tenant of the idp tenant is discarded and created again', function () {
    $leftover = existingIdpJobTenant(SUBDOMAIN_CREATE_TENANT_FROM_IDP_JOB, IDP_TENANT_ID_CREATE_TENANT_FROM_IDP_JOB, provisioned: false);

    $service = $this->mock(NewTenantSetupService::class);
    $service->shouldReceive('discardTenant')
        ->once()
        ->withArgs(static fn(Tenant $tenant): bool => $tenant->tenantId() === $leftover->tenantId());
    $service->shouldReceive('createTenant')->once()->andReturn(new Tenant());

    makeJob()->handle($this->app->make(TenantRepository::class), $service);

    Queue::assertPushed(
        ReportTenantProvisionedToIdpJob::class,
        static fn(ReportTenantProvisionedToIdpJob $job): bool => $job->status === 'created',
    );
});
test('creates tenant with the iam owner as first administrator and reports created', function () {
    $service = $this->mock(NewTenantSetupService::class);
    $service->shouldReceive('createTenant')
        ->once()
        ->withArgs(
            static fn(string $subdomain, string $name, string $adminEmail, string $adminPassword, string|null $idpTenantId, string|null $adminName, string|null $adminOidcSub): bool => $subdomain === SUBDOMAIN_CREATE_TENANT_FROM_IDP_JOB
                && $name === 'Acme Corp'
                && $adminEmail === 'owner@acme.test'
                && strlen($adminPassword) === 32
                && $idpTenantId === IDP_TENANT_ID_CREATE_TENANT_FROM_IDP_JOB
                && $adminName === 'Ama Owusu'
                && $adminOidcSub === 'iam-user-7',
        )
        ->andReturn(new Tenant());

    makeJob()->handle($this->app->make(TenantRepository::class), $service);

    Queue::assertPushed(
        ReportTenantProvisionedToIdpJob::class,
        static fn(ReportTenantProvisionedToIdpJob $job): bool => $job->idpTenantId === IDP_TENANT_ID_CREATE_TENANT_FROM_IDP_JOB
            && $job->environmentKey === ENVIRONMENT_KEY_CREATE_TENANT_FROM_IDP_JOB
            && $job->status === 'created',
    );
});
test('a permanently failed job reports the failure to the idp', function () {
    makeJob()->failed(new RuntimeException('database server unreachable'));

    Queue::assertPushed(
        ReportTenantProvisionedToIdpJob::class,
        static fn(ReportTenantProvisionedToIdpJob $job): bool => $job->idpTenantId === IDP_TENANT_ID_CREATE_TENANT_FROM_IDP_JOB
            && $job->status === 'failed'
            && $job->error === 'Creating the tenant failed: RuntimeException',
    );
});
// ── Helpers ───────────────────────────────────────────────────────────────
function makeJob(): CreateTenantFromIdpJob
{
    return new CreateTenantFromIdpJob(
        IDP_TENANT_ID_CREATE_TENANT_FROM_IDP_JOB,
        'Acme Corp',
        SUBDOMAIN_CREATE_TENANT_FROM_IDP_JOB,
        ENVIRONMENT_KEY_CREATE_TENANT_FROM_IDP_JOB,
        'owner@acme.test',
        'Ama Owusu',
        'iam-user-7',
    );
}

function existingIdpJobTenant(string $id, string|null $idpTenantId, bool $provisioned): Tenant
{
    $tenant = new Tenant(['id' => $id, 'name' => 'Existing Tenant', 'is_suspended' => false, 'idp_tenant_id' => $idpTenantId]);
    $tenant->forceFill(['provisioned_at' => $provisioned ? now() : null]);
    $tenant->saveQuietly();

    return $tenant;
}

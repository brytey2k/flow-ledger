<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Tenant;
use App\Repositories\TenantRepository;
use App\Services\NewTenantSetupService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Creates a tenant requested by the IAM IdP, with the IAM tenant owner as its
 * first administrator. Creation is idempotent: a provisioned tenant of the IdP
 * tenant is only re-reported as `already_exists`, a half-built one left by an
 * earlier attempt is discarded and created again, and a subdomain held by
 * another tenant is reported as `failed`. When every attempt fails, the
 * failure is reported back to the IdP.
 */
class CreateTenantFromIdpJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public const SUBDOMAIN_TAKEN_ERROR = 'The subdomain is already used by another tenant on this application.';

    public int $tries = 3;

    public function __construct(
        public readonly string $idpTenantId,
        public readonly string $name,
        public readonly string $subdomain,
        public readonly string $environmentKey,
        public readonly string $ownerEmail,
        public readonly string $ownerName,
        public readonly string $ownerSub,
    ) {}

    /** @return list<int> */
    public function backoff(): array
    {
        return [30, 60, 120];
    }

    public function handle(TenantRepository $tenantRepository, NewTenantSetupService $newTenantSetupService): void
    {
        $existingTenants = $tenantRepository->findProvisioningConflicts($this->idpTenantId, $this->subdomain);

        // The subdomain belongs to another tenant: never touch it, say why.
        if ($existingTenants->contains(fn(Tenant $tenant): bool => $tenant->getAttribute('idp_tenant_id') !== $this->idpTenantId)) {
            ReportTenantProvisionedToIdpJob::dispatch($this->idpTenantId, $this->environmentKey, 'failed', self::SUBDOMAIN_TAKEN_ERROR);

            return;
        }

        // Already provisioned: only re-report, keeping retries and duplicates safe.
        if ($existingTenants->contains(static fn(Tenant $tenant): bool => $tenant->isProvisioned())) {
            ReportTenantProvisionedToIdpJob::dispatch($this->idpTenantId, $this->environmentKey, 'already_exists');

            return;
        }

        // Left behind by an earlier attempt that died part-way: start over.
        foreach ($existingTenants as $tenant) {
            Log::warning('Discarding half-provisioned tenant before retrying IdP provisioning', [
                'tenant_id' => $tenant->tenantId(),
                'idp_tenant_id' => $this->idpTenantId,
            ]);
            $newTenantSetupService->discardTenant($tenant);
        }

        // The IAM tenant owner becomes the first administrator, as an SSO user;
        // the random local password is never known to anyone.
        $newTenantSetupService->createTenant(
            $this->subdomain,
            $this->name,
            $this->ownerEmail,
            Str::random(32),
            $this->idpTenantId,
            adminName: $this->ownerName,
            adminOidcSub: $this->ownerSub,
        );

        ReportTenantProvisionedToIdpJob::dispatch($this->idpTenantId, $this->environmentKey, 'created');
    }

    /** Called once every attempt is used up: make the failure visible in IAM. */
    public function failed(Throwable $exception): void
    {
        Log::error('IdP tenant provisioning failed permanently', [
            'idp_tenant_id' => $this->idpTenantId,
            'subdomain' => $this->subdomain,
            'exception' => $exception::class,
        ]);

        ReportTenantProvisionedToIdpJob::dispatch(
            $this->idpTenantId,
            $this->environmentKey,
            'failed',
            'Creating the tenant failed: ' . class_basename($exception),
        );
    }
}

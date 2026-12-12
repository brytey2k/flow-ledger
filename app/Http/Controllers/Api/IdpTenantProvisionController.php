<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Exceptions\InvalidProvisionTokenException;
use App\Http\Controllers\Controller;
use App\Jobs\CreateTenantFromIdpJob;
use App\Jobs\ReportTenantProvisionedToIdpJob;
use App\Models\Tenant;
use App\Repositories\TenantRepository;
use App\Services\IamProvisionTokenVerifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Accepts tenant-provisioning requests from the IAM IdP. The request carries
 * a signed provision token whose claims describe the tenant to create; the
 * actual creation runs on the queue and the outcome is reported back to the
 * IdP via a machine-to-machine call.
 */
class IdpTenantProvisionController extends Controller
{
    private const SUBDOMAIN_PATTERN = '/^[a-z0-9-]+$/';

    private const SUBDOMAIN_MAX_LENGTH = 50;

    public function __construct(
        private readonly IamProvisionTokenVerifier $tokenVerifier,
        private readonly TenantRepository $tenantRepository,
    ) {}

    public function store(Request $request): JsonResponse
    {
        $rawToken = $request->input('provision_token');

        if (! is_string($rawToken) || $rawToken === '') {
            return response()->json(['message' => 'The provision_token field is required.'], 422);
        }

        try {
            $claims = $this->tokenVerifier->verify($rawToken);
        } catch (InvalidProvisionTokenException) {
            return response()->json(['message' => 'Invalid provision token.'], 401);
        }

        $idpTenantId = $claims['idp_tenant_id'] ?? null;
        $name = $claims['name'] ?? null;
        $subdomain = $claims['subdomain'] ?? null;
        $environmentKey = $claims['environment_key'] ?? null;
        $ownerEmail = $claims['owner_email'] ?? null;
        $ownerName = $claims['owner_name'] ?? null;
        $ownerSub = $claims['owner_sub'] ?? null;

        // The IAM tenant owner becomes the first administrator: without one
        // nobody could run the new tenant, so a token without them is refused.
        if (! is_string($idpTenantId) || $idpTenantId === ''
            || ! is_string($name) || $name === ''
            || ! is_string($subdomain) || strlen($subdomain) > self::SUBDOMAIN_MAX_LENGTH
            || preg_match(self::SUBDOMAIN_PATTERN, $subdomain) !== 1
            || ! is_string($environmentKey) || $environmentKey === ''
            || ! is_string($ownerEmail) || filter_var($ownerEmail, FILTER_VALIDATE_EMAIL) === false
            || ! is_string($ownerName) || trim($ownerName) === ''
            || ! is_string($ownerSub) || $ownerSub === '') {
            return response()->json(['message' => 'Provision token claims are missing or invalid.'], 422);
        }

        // Idempotency: a subdomain held by another tenant is reported as failed;
        // a provisioned tenant of this IdP tenant is only re-confirmed. A
        // half-provisioned tenant of this IdP tenant is retried by the job.
        $existingTenants = $this->tenantRepository->findProvisioningConflicts($idpTenantId, $subdomain);

        if ($existingTenants->contains(static fn(Tenant $tenant): bool => $tenant->getAttribute('idp_tenant_id') !== $idpTenantId)) {
            ReportTenantProvisionedToIdpJob::dispatch($idpTenantId, $environmentKey, 'failed', CreateTenantFromIdpJob::SUBDOMAIN_TAKEN_ERROR);

            return response()->json(['status' => 'accepted'], 202);
        }

        if ($existingTenants->contains(static fn(Tenant $tenant): bool => $tenant->isProvisioned())) {
            ReportTenantProvisionedToIdpJob::dispatch($idpTenantId, $environmentKey, 'already_exists');

            return response()->json(['status' => 'accepted'], 202);
        }

        CreateTenantFromIdpJob::dispatch($idpTenantId, $name, $subdomain, $environmentKey, $ownerEmail, trim($ownerName), $ownerSub);

        return response()->json(['status' => 'accepted'], 202);
    }
}

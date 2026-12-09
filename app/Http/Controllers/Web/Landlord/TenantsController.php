<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Landlord;

use App\Http\Controllers\Controller;
use App\Http\Inertia\Data\Landlord\IdpTenantOptionData;
use App\Http\Inertia\Data\Landlord\ImpersonationUserData;
use App\Http\Inertia\Data\Landlord\LandlordTenantData;
use App\Http\Inertia\Data\Landlord\TenantCreateProps;
use App\Http\Inertia\Data\Landlord\TenantEditProps;
use App\Http\Inertia\Data\Landlord\TenantRowData;
use App\Http\Inertia\Data\Landlord\TenantSelectUserProps;
use App\Http\Inertia\Data\Landlord\TenantsIndexProps;
use App\Http\Inertia\Data\PaginationData;
use App\Http\Middleware\AddSecurityHeaders;
use App\Http\Requests\IndexFilterRequest;
use App\Http\Requests\Landlord\PostImpersonateTenantRequest;
use App\Http\Requests\Landlord\TenantCreateRequest;
use App\Http\Requests\Landlord\TenantDeleteRequest;
use App\Http\Requests\Landlord\TenantResetRequest;
use App\Http\Requests\Landlord\TenantUpdateRequest;
use App\Models\Tenant;
use App\Services\IdpTenantService;
use App\Services\NewTenantSetupService;
use App\Services\TenantImpersonationService;
use App\Services\TenantResetService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Stancl\Tenancy\Jobs\DeleteDatabase;
use Throwable;

class TenantsController extends Controller
{
    public function index(IndexFilterRequest $request, IdpTenantService $idpTenantService): Response
    {
        $filters = $request->filters();
        $search = $filters['q'] ?? null;
        $status = $filters['status'] ?? null;
        /** @var \Illuminate\Database\Eloquent\Collection<int, Tenant> $tenants */
        $tenants = Tenant::with('domains')
            ->when($search, fn($query) => $query->where(
                fn($query) => $query->where('id', 'ilike', "%{$search}%")
                    ->orWhereHas('domains', fn($query) => $query->where('domain', 'ilike', "%{$search}%")),
            ))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        if ($status !== null) {
            $tenants = $tenants->filter(fn(Tenant $tenant): bool => $tenant->isSuspended() === ($status === 'suspended'))->values();
        }
        $idpTenantNames = $this->fetchIdpTenantNames($idpTenantService);

        return Inertia::render('Landlord/Tenants/Index', new TenantsIndexProps(
            tenants: array_values($tenants->map(static fn(Tenant $tenant): TenantRowData => TenantRowData::fromModel($tenant, $idpTenantNames))->all()),
            query: $search,
            status: $status,
        ));
    }

    public function create(IdpTenantService $idpTenantService): Response
    {
        return Inertia::render('Landlord/Tenants/Create', new TenantCreateProps(
            idpTenants: IdpTenantOptionData::listOf($this->fetchIdpTenants($idpTenantService)),
        ));
    }

    public function store(TenantCreateRequest $request, NewTenantSetupService $service): RedirectResponse
    {
        /** @var array{id: string, name: string, admin_email: string, admin_password: string, idp_tenant_id?: string|null} $data */
        $data = $request->validated();

        $service->createTenant(
            $data['id'],
            $data['name'],
            $data['admin_email'],
            $data['admin_password'],
            $data['idp_tenant_id'] ?? null,
        );

        return redirect()
            ->route('landlord.tenants.index')
            ->with('success', __('flash.tenants.created'));
    }

    public function edit(Tenant $tenant, IdpTenantService $idpTenantService): Response
    {
        $name = $tenant->getAttribute('name');
        $idpTenantId = $tenant->getAttribute('idp_tenant_id');

        return Inertia::render('Landlord/Tenants/Edit', new TenantEditProps(
            id: $tenant->tenantId(),
            name: is_scalar($name) ? (string) $name : '',
            idpTenantId: is_scalar($idpTenantId) && (string) $idpTenantId !== '' ? (string) $idpTenantId : null,
            idpTenants: IdpTenantOptionData::listOf($this->fetchIdpTenants($idpTenantService)),
        ));
    }

    public function update(TenantUpdateRequest $request, Tenant $tenant): RedirectResponse
    {
        /** @var array{name: string, idp_tenant_id?: string|null} $data */
        $data = $request->validated();

        $tenant->update([
            'name' => $data['name'],
            'idp_tenant_id' => $data['idp_tenant_id'] ?? null,
        ]);

        return redirect()
            ->route('landlord.tenants.index')
            ->with('success', __('flash.tenants.updated'));
    }

    /** @return list<array{id: int|string, name: string, slug: string}> */
    private function fetchIdpTenants(IdpTenantService $idpTenantService): array
    {
        try {
            return $idpTenantService->listTenants();
        } catch (Throwable) {
            return [];
        }
    }

    /** @return array<string, string> */
    private function fetchIdpTenantNames(IdpTenantService $idpTenantService): array
    {
        try {
            return $idpTenantService->getTenantNamesById();
        } catch (Throwable) {
            return [];
        }
    }

    public function suspend(Tenant $tenant): RedirectResponse
    {
        $tenant->update(['is_suspended' => true]);

        return back()->with('success', __('flash.tenants.suspended'));
    }

    public function unsuspend(Tenant $tenant): RedirectResponse
    {
        $tenant->update(['is_suspended' => false]);

        return back()->with('success', __('flash.tenants.reactivated'));
    }

    public function reset(TenantResetRequest $request, Tenant $tenant, TenantResetService $tenantResetService): RedirectResponse
    {
        $expectedName = $this->resolveTenantName($tenant);
        $providedName = trim($request->string('confirm_tenant_name')->toString());

        if (strcasecmp($providedName, $expectedName) !== 0) {
            return redirect()
                ->route('landlord.tenants.index')
                ->with('error', __('flash.tenants.reset_confirm_mismatch'));
        }

        try {
            $tenantResetService->reset($tenant);
        } catch (Throwable $throwable) {
            report($throwable);

            return redirect()
                ->route('landlord.tenants.index')
                ->with('error', __('flash.tenants.reset_failed'));
        }

        return redirect()
            ->route('landlord.tenants.index')
            ->with('success', __('flash.tenants.reset_success'));
    }

    public function destroy(TenantDeleteRequest $request, Tenant $tenant): RedirectResponse
    {
        $expectedName = $this->resolveTenantName($tenant);
        $providedName = trim($request->string('confirm_tenant_name')->toString());

        if (strcasecmp($providedName, $expectedName) !== 0) {
            return redirect()
                ->route('landlord.tenants.index')
                ->with('error', __('flash.tenants.delete_confirm_mismatch'));
        }

        try {
            if ($request->boolean('delete_database')) {
                dispatch_sync(new DeleteDatabase($tenant));
            }

            $tenant->delete();
        } catch (Throwable $throwable) {
            report($throwable);

            return redirect()
                ->route('landlord.tenants.index')
                ->with('error', __('flash.tenants.delete_failed'));
        }

        return redirect()
            ->route('landlord.tenants.index')
            ->with('success', __('flash.tenants.deleted'));
    }

    public function selectUser(Tenant $tenant, Request $request, TenantImpersonationService $impersonationService): Response
    {
        $tenant->loadMissing('domains');
        $page = (int) $request->query('page', 1);
        $users = $impersonationService->getTenantUsersPaginated($tenant, 15, $page);

        // Each "Impersonate" form here redirects to the workspace's primary address (see impersonate()).
        if ($tenant->domains->isNotEmpty()) {
            AddSecurityHeaders::allowFormsTo($request, $tenant->primary_domain_hostname);
        }

        return Inertia::render('Landlord/Tenants/SelectUser', new TenantSelectUserProps(
            tenant: LandlordTenantData::fromModel($tenant),
            users: array_values(array_map(ImpersonationUserData::fromModel(...), $users->items())),
            pagination: PaginationData::fromPaginator($users),
            csrfToken: (string) csrf_token(),
        ));
    }

    public function users(Tenant $tenant, Request $request, TenantImpersonationService $impersonationService): JsonResponse
    {
        $query = $request->string('q')->toString();
        $users = $impersonationService->searchTenantUsers($tenant, $query);

        return response()->json($users->map(fn($u) => [
            'id' => $u->id,
            'name' => trim($u->first_name . ' ' . $u->last_name),
            'email' => $u->email,
        ]));
    }

    public function impersonate(PostImpersonateTenantRequest $request, Tenant $tenant, TenantImpersonationService $impersonationService): RedirectResponse
    {
        $userIdentifier = $request->string('user_identifier')->toString();
        $user = $impersonationService->findTenantUser($tenant, $userIdentifier);

        if ($user === null) {
            return back()->withInput()->with('error', __('flash.landlord.impersonate_user_not_found'));
        }

        if (! $tenant->domains()->exists()) {
            return back()->withInput()->with('error', __('flash.landlord.impersonate_no_domain'));
        }

        // The primary address, as single sign-on uses, and the one selectUser() lets this redirect reach.
        $domain = $tenant->primary_domain_hostname;

        $token = $impersonationService->createImpersonationToken($tenant, $user);

        $port = $request->getPort();
        $scheme = $request->getScheme();
        $isDefaultPort = ($scheme === 'http' && $port === 80) || ($scheme === 'https' && $port === 443);

        $url = sprintf(
            '%s://%s/impersonate/%s',
            $scheme,
            $isDefaultPort ? $domain : $domain . ':' . $port,
            $token->token,
        );

        return redirect($url);
    }

    private function resolveTenantName(Tenant $tenant): string
    {
        $name = $tenant->getAttribute('name');
        $key = $tenant->getTenantKey();
        $id = is_scalar($key) ? (string) $key : '';

        return is_string($name) && $name !== '' ? $name : $id;
    }
}

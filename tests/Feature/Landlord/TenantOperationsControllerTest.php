<?php

declare(strict_types=1);

uses(Tests\LandlordTestCase::class);
use App\Enums\AuditLogStatus;
use App\Enums\TenantFixUp;
use App\Models\Landlord\AuditLog;
use App\Services\TenantAnnouncementService;
use App\Services\TenantFailedJobService;
use App\Services\TenantFixUpService;
use App\Services\TenantHealthService;
use App\Services\TenantStorageService;
use App\Services\TenantUserAdminService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

function opsAsLandlord(): mixed
{
    return test()->actingAs(test()->landlordUser, 'landlord');
}

test('guests are redirected from every operations page', function (string $routeName) {
    $this->get(route($routeName, $this->tenant))->assertRedirect();
})->with([
    'landlord.tenants.fix-ups.index',
    'landlord.tenants.health.index',
    'landlord.tenants.failed-jobs.index',
    'landlord.tenants.storage.index',
    'landlord.tenants.user-admin.index',
    'landlord.tenants.announcements.edit',
]);

test('fix-ups page lists every fix-up', function () {
    opsAsLandlord()->get(route('landlord.tenants.fix-ups.index', $this->tenant))
        ->assertOk()
        ->assertInertia(fn(Assert $page) => $page
            ->component('Landlord/Tenants/FixUps')
            ->where('tenant.id', $this->tenant->id)
            ->has('fixUps', count(TenantFixUp::cases()))
            ->where('fixUps.0', [
                'value' => 'force-cancel-request',
                'label' => 'Force-cancel a stuck request',
                'description' => TenantFixUp::ForceCancelRequest->description(),
                'asksKind' => true,
                'recordLabel' => 'Request ID',
                'recordRequired' => true,
            ])
            ->where('fixUps.1.label', 'Re-open a settled retirement')
            ->where('fixUps.1.recordLabel', 'Retirement ID')
            ->where('fixUps.2.label', 'Reverse a disbursement')
            ->where('fixUps.3.recordRequired', false)
            ->where('fixUps.3.recordLabel', 'Payment request ID (optional)'));
});

test('running a fix-up is audited with the landlord user', function () {
    $this->mock(TenantFixUpService::class)
        ->shouldReceive('reverseDisbursement')->once()->with(Mockery::any(), 42, $this->landlordUser->email)
        ->andReturn(['disbursements_reversed' => 1, 'cashbook_entries_removed' => 1]);

    opsAsLandlord()->post(route('landlord.tenants.fix-ups.run', [$this->tenant, TenantFixUp::ReverseDisbursement->value]), ['record_id' => 42])
        ->assertRedirect()
        ->assertSessionHas('success');

    $log = AuditLog::firstOrFail();
    expect($log->action)->toBe('reverse-disbursement')
        ->and($log->status)->toBe(AuditLogStatus::Completed)
        ->and($log->landlord_user_email)->toBe($this->landlordUser->email)
        ->and($log->filters['record_id'])->toBe(42)
        ->and($log->result)->toBe(['disbursements_reversed' => 1, 'cashbook_entries_removed' => 1]);
});

test('a refused fix-up flashes the reason and is logged as failed', function () {
    $this->mock(TenantFixUpService::class)
        ->shouldReceive('reopenRetirement')->once()->andThrow(new LogicException('Only a settled retirement can be re-opened.'));

    opsAsLandlord()->post(route('landlord.tenants.fix-ups.run', [$this->tenant, 'reopen-retirement']), ['record_id' => 1])
        ->assertSessionHas('error', 'Only a settled retirement can be re-opened.');

    expect(AuditLog::firstOrFail()->status)->toBe(AuditLogStatus::Failed);
});

test('a fix-up on a missing record reports not found', function () {
    $this->mock(TenantFixUpService::class)->shouldReceive('forceCancel')->once()->andThrow(new ModelNotFoundException());

    opsAsLandlord()->post(route('landlord.tenants.fix-ups.run', [$this->tenant, 'force-cancel-request']), ['kind' => 'payment', 'record_id' => 999])
        ->assertSessionHas('error');
});

test('fix-up validates its input', function () {
    opsAsLandlord()->post(route('landlord.tenants.fix-ups.run', [$this->tenant, 'force-cancel-request']), ['record_id' => 1])
        ->assertSessionHasErrors('kind');
    opsAsLandlord()->post(route('landlord.tenants.fix-ups.run', [$this->tenant, 'reopen-retirement']), [])
        ->assertSessionHasErrors('record_id');
});

test('health page renders the snapshot', function () {
    $this->mock(TenantHealthService::class)->shouldReceive('snapshot')->once()->andReturn([
        'payment_requests' => ['draft' => 3], 'retirements' => [], 'blocked_stages' => 2, 'stale_stages' => 1,
        'overdue_retirements' => 4, 'failed_jobs' => 5, 'last_activity_at' => null, 'attachments' => 6,
        'storage_bytes' => 2048, 'users' => ['active' => 7],
        'last_backup_at' => '2026-10-17 06:00:00', 'last_backup_verified_at' => null,
    ]);

    opsAsLandlord()->get(route('landlord.tenants.health.index', $this->tenant))
        ->assertOk()
        ->assertInertia(fn(Assert $page) => $page
            ->component('Landlord/Tenants/Health')
            ->where('blockedStages', 2)
            ->where('staleStages', 1)
            ->where('staleDays', TenantHealthService::STALE_STAGE_DAYS)
            ->where('overdueRetirements', 4)
            ->where('failedJobs', 5)
            ->where('attachments', 6)
            ->where('storageSize', '2 KB')
            ->where('lastBackupAgo', fn($ago) => is_string($ago) && str_ends_with($ago, 'ago'))
            ->where('lastRestoreTestAgo', null)
            ->where('lastActivityAgo', null)
            ->where('paymentRequests', [['label' => 'Draft', 'count' => 3]])
            ->where('retirements', [])
            ->where('users', [['label' => 'Active', 'count' => 7]]));
});

test('failed jobs page lists jobs and retry is audited', function () {
    $service = $this->mock(TenantFailedJobService::class);
    $service->shouldReceive('list')->once()->andReturn([[
        'scope' => 'central', 'uuid' => 'abc-123', 'queue' => 'default', 'job' => 'App\\Jobs\\Example',
        'exception' => 'Boom', 'failed_at' => '2026-10-12 10:00:00',
    ]]);
    $service->shouldReceive('retry')->once()->with(Mockery::any(), 'central', 'abc-123');

    opsAsLandlord()->get(route('landlord.tenants.failed-jobs.index', $this->tenant))->assertOk()
        ->assertInertia(fn(Assert $page) => $page
            ->component('Landlord/Tenants/FailedJobs')
            ->where('jobs', [[
                'scope' => 'central', 'uuid' => 'abc-123', 'queue' => 'default', 'job' => 'App\\Jobs\\Example',
                'exception' => 'Boom', 'failedAt' => '2026-10-12 10:00:00',
            ]]));
    opsAsLandlord()->post(route('landlord.tenants.failed-jobs.retry', [$this->tenant, 'central', 'abc-123']))->assertSessionHas('success');

    expect(AuditLog::firstOrFail()->action)->toBe('retry-failed-job');
});

test('failed job discard rejects jobs from other tenants', function () {
    $this->mock(TenantFailedJobService::class)->shouldReceive('discard')->once()->andThrow(new InvalidArgumentException('That failed job does not belong to this tenant.'));

    opsAsLandlord()->delete(route('landlord.tenants.failed-jobs.discard', [$this->tenant, 'central', 'nope']))->assertSessionHas('error');
});

test('storage page renders and cleanup is audited', function () {
    $service = $this->mock(TenantStorageService::class);
    $service->shouldReceive('report')->once()->andReturn([
        'usage' => [['type' => 'PaymentRequest', 'files' => 2, 'bytes' => 2048]],
        'orphaned_files' => ['payment-requests/1/a.pdf'], 'orphaned_bytes' => 10, 'missing_files' => [],
    ]);
    $service->shouldReceive('deleteOrphans')->once()->andReturn(['orphaned_files_deleted' => 1, 'bytes_freed' => 10]);

    opsAsLandlord()->get(route('landlord.tenants.storage.index', $this->tenant))->assertOk()
        ->assertInertia(fn(Assert $page) => $page
            ->component('Landlord/Tenants/Storage')
            ->where('usage', [['type' => 'PaymentRequest', 'files' => 2, 'size' => '2 KB']])
            ->where('orphanedFiles', ['payment-requests/1/a.pdf'])
            ->where('orphanedCount', 1)
            ->where('orphanedSize', '0 KB')
            ->where('missingFiles', [])
            ->where('missingCount', 0));
    opsAsLandlord()->post(route('landlord.tenants.storage.cleanup', $this->tenant))->assertSessionHas('success');

    expect(AuditLog::firstOrFail()->result)->toBe(['orphaned_files_deleted' => 1, 'bytes_freed' => 10]);
});

test('user admin page lists users and actions are audited', function () {
    $service = $this->mock(TenantUserAdminService::class);
    $service->shouldReceive('list')->once()->andReturn([[
        'id' => 9, 'name' => 'Ada Lovelace', 'email' => 'ada@example.com', 'status' => 'suspended', 'sso_linked' => false, 'is_oidc_user' => true, 'two_step' => true,
    ]]);
    $service->shouldReceive('unlock')->once()->with(Mockery::any(), 9);
    $service->shouldReceive('forceLogout')->once()->with(Mockery::any(), 9);
    $service->shouldReceive('resetTwoStep')->once()->with(Mockery::any(), 9);

    opsAsLandlord()->get(route('landlord.tenants.user-admin.index', $this->tenant))
        ->assertOk()
        ->assertInertia(fn(Assert $page) => $page
            ->component('Landlord/Tenants/UserAdmin')
            ->where('search', '')
            ->where('users', [[
                'id' => 9, 'name' => 'Ada Lovelace', 'email' => 'ada@example.com', 'status' => 'suspended', 'statusLabel' => 'Suspended',
                'isOidcUser' => true, 'ssoLinked' => false, 'twoStep' => true,
            ]]));
    opsAsLandlord()->post(route('landlord.tenants.user-admin.unlock', [$this->tenant, 9]))->assertSessionHas('success');
    opsAsLandlord()->post(route('landlord.tenants.user-admin.force-logout', [$this->tenant, 9]))->assertSessionHas('success');
    opsAsLandlord()->post(route('landlord.tenants.user-admin.reset-two-step', [$this->tenant, 9]))->assertSessionHas('success', __('flash.tenants.user_two_step_reset'));

    expect(AuditLog::pluck('action')->all())->toBe(['unlock-user', 'force-logout-user', 'reset-user-two-step']);
});

test('user admin reports a business rule refusal', function () {
    $this->mock(TenantUserAdminService::class)->shouldReceive('unlock')->once()->andThrow(new LogicException('Only suspended users can be unlocked.'));

    opsAsLandlord()->post(route('landlord.tenants.user-admin.unlock', [$this->tenant, 1]))->assertSessionHas('error', 'Only suspended users can be unlocked.');
});

test('announcements can be edited and are audited', function () {
    opsAsLandlord()->get(route('landlord.tenants.announcements.edit', $this->tenant))->assertOk()
        ->assertInertia(fn(Assert $page) => $page
            ->component('Landlord/Tenants/Announcements')
            ->where('tenant.id', $this->tenant->id)
            ->has('announcementMessage')
            ->has('announcementLevel')
            ->has('maintenanceMode')
            ->has('maintenanceMessage'));

    opsAsLandlord()->put(route('landlord.tenants.announcements.update', $this->tenant), [
        'announcement_message' => 'Planned downtime tonight', 'announcement_level' => 'warning',
        'maintenance_mode' => '1', 'maintenance_message' => 'Back soon',
    ])->assertSessionHas('success');

    expect(app(TenantAnnouncementService::class)->get($this->tenant->fresh()))->toBe([
        'announcement_message' => 'Planned downtime tonight', 'announcement_level' => 'warning',
        'maintenance_mode' => true, 'maintenance_message' => 'Back soon',
    ]);
    expect(AuditLog::firstOrFail()->action)->toBe('update-announcements');
});

test('announcement level is validated', function () {
    opsAsLandlord()->put(route('landlord.tenants.announcements.update', $this->tenant), ['announcement_level' => 'loud'])
        ->assertSessionHasErrors('announcement_level');
});

test('export download is limited to the owning tenant and audited', function () {
    Storage::fake('local');
    Storage::disk('local')->put('tenant-exports/x/a.zip', 'zip');
    $log = AuditLog::create([
        'tenant_id' => $this->tenant->getTenantKey(), 'action' => 'export-tenant-data',
        'status' => AuditLogStatus::Completed, 'artifact_path' => 'tenant-exports/x/a.zip',
    ]);
    $other = AuditLog::create([
        'tenant_id' => 'someone-else', 'action' => 'export-tenant-data',
        'status' => AuditLogStatus::Completed, 'artifact_path' => 'tenant-exports/x/a.zip',
    ]);

    opsAsLandlord()->get(route('landlord.tenants.data-tools.download', [$this->tenant, $other]))->assertNotFound();
    opsAsLandlord()->get(route('landlord.tenants.data-tools.download', [$this->tenant, $log]))->assertOk()->assertDownload();

    expect(AuditLog::where('action', 'download-export')->count())->toBe(1);
});

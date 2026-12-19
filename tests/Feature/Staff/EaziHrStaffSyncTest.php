<?php

declare(strict_types=1);

uses(Tests\TenantAppTestCase::class);
use App\Enums\Tenant\EaziHrSyncState;
use App\Enums\Tenant\EmploymentStatus;
use App\Enums\UssdAdvanceProblem;
use App\Models\Tenant\Branch;
use App\Models\Tenant\Department;
use App\Models\Tenant\PaymentRequest;
use App\Models\Tenant\Position;
use App\Models\Tenant\Staff;
use App\Services\SettingsService;
use App\Services\SsoClientService;
use App\Services\Ussd\UssdAdvanceService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Lcobucci\JWT\Configuration;
use Lcobucci\JWT\Signer\Key\InMemory;
use Lcobucci\JWT\Signer\Rsa\Sha256;

const EAZI_HR_SYNC_CLIENT = 'eazi-hr-m2m-client';
const EAZI_HR_SYNC_ISSUER = 'https://iam.example.com';
const EAZI_HR_SYNC_ID = '0193f3a2-7c1e-7d4b-9a6f-2b8c1d0e5f42';
const EAZI_HR_OTHER_ID = '0193f3a2-7c1e-7d4b-9a6f-2b8c1d0e5f99';

beforeEach(function () {
    config(['cache.default' => 'array']);
    Cache::flush();
    config([
        'sso.idp_url' => EAZI_HR_SYNC_ISSUER,
        'sso.product_slug' => 'flow-ledger',
        'eazi-hr.client_id' => EAZI_HR_SYNC_CLIENT,
    ]);

    $this->tenant->forceFill(['idp_tenant_id' => 'iam-' . Str::lower(Str::random(10)), 'is_suspended' => false])->save();
    app(SettingsService::class)->setEaziHrStaffSyncEnabled(true);
    app(SettingsService::class)->setEaziHrSyncState(EaziHrSyncState::Adopting, now()->toIso8601String());

    $this->mock(SsoClientService::class)->shouldReceive('getIdpPublicKeyPem')->andReturn(eaziHrSyncKeys()['public']);
});

/** @return array{private: string, public: string} */
function eaziHrSyncKeys(bool $other = false): array
{
    static $keys = [];

    if (! isset($keys[$other ? 1 : 0])) {
        $resource = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        openssl_pkey_export($resource, $privateKey);
        $keys[$other ? 1 : 0] = ['private' => $privateKey, 'public' => openssl_pkey_get_details($resource)['key']];
    }

    return $keys[$other ? 1 : 0];
}

/**
 * An IAM client-credentials token, as IAM issues it to Eazi HR for this organisation unless told otherwise.
 *
 * @param string $client
 * @param list<string>|null $audience
 * @param array<string, mixed> $claims extra claims
 * @param bool $forged
 */
function eaziHrSyncToken(string $client = EAZI_HR_SYNC_CLIENT, array|null $audience = null, array $claims = [], bool $forged = false): string
{
    $configuration = Configuration::forAsymmetricSigner(new Sha256(), InMemory::plainText(eaziHrSyncKeys($forged)['private']), InMemory::plainText('unused'));
    $now = new DateTimeImmutable();
    $builder = $configuration->builder()
        ->issuedBy(EAZI_HR_SYNC_ISSUER)
        ->relatedTo($client)
        ->permittedFor(...($audience ?? [$client, 'flow-ledger|' . test()->tenant->idp_tenant_id]))
        ->identifiedBy((string) Str::uuid())
        ->issuedAt($now)
        ->canOnlyBeUsedAfter($now)
        ->expiresAt($now->modify('+5 minutes'))
        ->withHeader('kid', 'iam-key-1');
    foreach ($claims as $name => $value) {
        $builder = $builder->withClaim($name, $value);
    }

    return $builder->getToken($configuration->signer(), $configuration->signingKey())->toString();
}

/** @param array<string, mixed> $overrides */
function eaziHrSyncRecord(array $overrides = []): array
{
    return array_replace([
        'version' => 1,
        'staff_number' => 'EMP-0042',
        'first_name' => 'Ama',
        'last_name' => 'Mensah',
        'other_names' => null,
        'email' => 'ama.mensah@example.com',
        'phone' => '+233244000000',
        'department' => 'Finance',
        'position' => 'Accounts Officer',
        'branch' => test()->branch->name,
        'hired_on' => '2025-03-01',
        'terminated_on' => null,
        'status' => 'active',
    ], $overrides);
}

function eaziHrSyncUrl(string $id = EAZI_HR_SYNC_ID): string
{
    return 'http://' . config('app.central_url') . '/api/v1/integrations/eazi-hr/employees/' . $id;
}

/** @param array<string, mixed> $record */
function sendEaziHrRecord(array $record, string|null $token = null, string $id = EAZI_HR_SYNC_ID): Illuminate\Testing\TestResponse
{
    return test()->putJson(eaziHrSyncUrl($id), $record, ['Authorization' => 'Bearer ' . ($token ?? eaziHrSyncToken())]);
}

test('a new staff member is added, linked, and placed in the branch Eazi HR names', function () {
    $response = sendEaziHrRecord(eaziHrSyncRecord());

    $response->assertOk()->assertJsonPath('applied', true)
        ->assertJsonPath('data.external_id', EAZI_HR_SYNC_ID)
        ->assertJsonPath('data.department', 'Finance')
        ->assertJsonPath('data.branch', $this->branch->name)
        ->assertJsonPath('data.status', 'active');

    $staff = Staff::query()->where('eazi_hr_id', EAZI_HR_SYNC_ID)->sole();
    expect($staff->first_name)->toBe('Ama')
        ->and($staff->email)->toBe('ama.mensah@example.com')
        ->and($staff->branch_id)->toBe($this->branch->id)
        ->and($staff->eazi_hr_version)->toBe(1)
        ->and($staff->employment_status)->toBe(EmploymentStatus::Active)
        ->and(Department::query()->where('name', 'Finance')->count())->toBe(1)
        ->and(Position::query()->where('name', 'Accounts Officer')->count())->toBe(1);
});

test('the id is matched in any case and kept in lower case', function () {
    sendEaziHrRecord(eaziHrSyncRecord(), id: strtoupper(EAZI_HR_SYNC_ID))->assertOk()->assertJsonPath('data.external_id', EAZI_HR_SYNC_ID);
    sendEaziHrRecord(eaziHrSyncRecord(['version' => 2, 'first_name' => 'Akosua']))->assertOk()->assertJsonPath('applied', true);

    expect(Staff::query()->where('eazi_hr_id', EAZI_HR_SYNC_ID)->sole()->first_name)->toBe('Akosua');
});

test('an existing staff member is linked by local id, keeping their login and their branch when Eazi HR names an unknown one', function () {
    $department = Department::factory()->create(['name' => 'Finance']);
    $existing = Staff::factory()->withUser($this->user)->withBranch($this->branch)->create([
        'email' => 'Ama.Mensah@Example.com',
        'department_id' => $department->id,
    ]);

    sendEaziHrRecord(eaziHrSyncRecord(['local_id' => (string) $existing->id, 'branch' => 'A Branch Flow Ledger Does Not Have', 'department' => 'FINANCE']))
        ->assertOk()->assertJsonPath('data.local_id', (string) $existing->id);

    $existing->refresh();
    expect($existing->eazi_hr_id)->toBe(EAZI_HR_SYNC_ID)
        ->and($existing->user_id)->toBe($this->user->id)
        ->and($existing->branch_id)->toBe($this->branch->id)
        ->and($existing->department_id)->toBe($department->id)
        ->and(Branch::query()->where('name', 'A Branch Flow Ledger Does Not Have')->exists())->toBeFalse();
});

test('a removed staff member Eazi HR names is brought back and linked', function () {
    $removed = Staff::factory()->create(['email' => 'ama.mensah@example.com']);
    $removed->delete();

    sendEaziHrRecord(eaziHrSyncRecord(['local_id' => (string) $removed->id]))->assertOk()->assertJsonPath('data.local_id', (string) $removed->id);

    expect($removed->fresh()->trashed())->toBeFalse();
});

test('a record no newer than the one applied changes nothing', function (int $version) {
    sendEaziHrRecord(eaziHrSyncRecord(['version' => 3]))->assertOk();

    sendEaziHrRecord(eaziHrSyncRecord(['version' => $version, 'first_name' => 'Older']))
        ->assertOk()->assertJsonPath('applied', false)->assertJsonPath('data.first_name', 'Ama');

    expect(Staff::query()->where('eazi_hr_id', EAZI_HR_SYNC_ID)->sole()->eazi_hr_version)->toBe(3);
})->with([2, 3]);

test('a newer record changes the details and the employment status', function () {
    sendEaziHrRecord(eaziHrSyncRecord())->assertOk();

    sendEaziHrRecord(eaziHrSyncRecord(['version' => 2, 'last_name' => 'Owusu', 'position' => 'Finance Manager', 'status' => 'suspended']))
        ->assertOk()->assertJsonPath('applied', true);

    $staff = Staff::query()->where('eazi_hr_id', EAZI_HR_SYNC_ID)->sole();
    expect($staff->last_name)->toBe('Owusu')
        ->and($staff->position?->name)->toBe('Finance Manager')
        ->and($staff->employment_status)->toBe(EmploymentStatus::Suspended);
});

test('a removed position of the same name is brought back rather than duplicated', function () {
    $position = Position::factory()->create(['name' => 'Accounts Officer']);
    $position->delete();

    sendEaziHrRecord(eaziHrSyncRecord(['position' => 'accounts officer']))->assertOk();

    expect(Staff::query()->where('eazi_hr_id', EAZI_HR_SYNC_ID)->sole()->position_id)->toBe($position->id)
        ->and($position->fresh()->trashed())->toBeFalse();
});

test('staff are never linked by email: an unlinked staff member with the same email is a conflict, not a match', function () {
    $unlinked = Staff::factory()->create(['email' => 'Ama.Mensah@example.com']);

    sendEaziHrRecord(eaziHrSyncRecord())->assertStatus(409)->assertJsonPath('code', 'email_taken')
        ->assertJsonPath('message', fn(string $message): bool => str_contains($message, "Staff {$unlinked->id}"));

    expect($unlinked->fresh()->eazi_hr_id)->toBeNull()
        ->and(Staff::query()->where('eazi_hr_id', EAZI_HR_SYNC_ID)->exists())->toBeFalse();
});

test('a local id already linked to another Eazi HR record is a conflict', function () {
    $linked = Staff::factory()->create(['eazi_hr_id' => EAZI_HR_OTHER_ID, 'eazi_hr_version' => 1]);

    sendEaziHrRecord(eaziHrSyncRecord(['local_id' => (string) $linked->id]))->assertStatus(409)->assertJsonPath('code', 'already_linked');

    expect(Staff::query()->where('eazi_hr_id', EAZI_HR_SYNC_ID)->exists())->toBeFalse();
});

test('a local id Flow Ledger does not have is a conflict', function () {
    sendEaziHrRecord(eaziHrSyncRecord(['local_id' => '999999']))->assertStatus(409)->assertJsonPath('code', 'local_record_missing');

    expect(Staff::query()->where('eazi_hr_id', EAZI_HR_SYNC_ID)->exists())->toBeFalse();
});

test('a local id that names another row than the one linked is a conflict', function () {
    sendEaziHrRecord(eaziHrSyncRecord())->assertOk();
    $other = Staff::factory()->create();

    sendEaziHrRecord(eaziHrSyncRecord(['version' => 2, 'local_id' => (string) $other->id]))->assertStatus(409)->assertJsonPath('code', 'local_id_mismatch');
});

test('the linked row\'s own local id is accepted on later records', function () {
    $local = sendEaziHrRecord(eaziHrSyncRecord())->assertOk()->json('data.local_id');

    sendEaziHrRecord(eaziHrSyncRecord(['version' => 2, 'local_id' => $local, 'first_name' => 'Akosua']))->assertOk()->assertJsonPath('applied', true);
});

test('linking a kept-out staff member brings them in', function () {
    $keptOut = Staff::factory()->create(['eazi_hr_kept_out' => true]);

    sendEaziHrRecord(eaziHrSyncRecord(['local_id' => (string) $keptOut->id]))->assertOk();

    expect($keptOut->fresh()->eazi_hr_kept_out)->toBeFalse();
});

test('records are refused while the link is off', function () {
    app(SettingsService::class)->setEaziHrSyncState(EaziHrSyncState::Off, now()->toIso8601String());

    sendEaziHrRecord(eaziHrSyncRecord())->assertStatus(409)->assertJsonPath('code', 'not_connected');

    expect(Staff::query()->where('eazi_hr_id', EAZI_HR_SYNC_ID)->exists())->toBeFalse();
});

test('changing to an email another staff member has is a conflict', function () {
    sendEaziHrRecord(eaziHrSyncRecord())->assertOk();
    Staff::factory()->create(['email' => 'kofi@example.com']);

    sendEaziHrRecord(eaziHrSyncRecord(['version' => 2, 'email' => 'KOFI@example.com']))->assertStatus(409)->assertJsonPath('code', 'email_taken');

    expect(Staff::query()->where('eazi_hr_id', EAZI_HR_SYNC_ID)->sole()->email)->toBe('ama.mensah@example.com');
});

test('a new staff member needs a department and a position, which an existing one keeps', function () {
    sendEaziHrRecord(eaziHrSyncRecord(['department' => null]))->assertUnprocessable()->assertJsonValidationErrors('department');
    sendEaziHrRecord(eaziHrSyncRecord(['position' => null]))->assertUnprocessable()->assertJsonValidationErrors('position');

    sendEaziHrRecord(eaziHrSyncRecord())->assertOk();
    sendEaziHrRecord(eaziHrSyncRecord(['version' => 2, 'department' => null, 'position' => null]))
        ->assertOk()->assertJsonPath('data.department', 'Finance')->assertJsonPath('data.position', 'Accounts Officer');
});

test('an invalid record is refused', function (array $overrides, string $field) {
    sendEaziHrRecord(eaziHrSyncRecord($overrides))->assertUnprocessable()->assertJsonValidationErrors($field);
})->with([
    'no version' => [['version' => null], 'version'],
    'version zero' => [['version' => 0], 'version'],
    'no first name' => [['first_name' => ''], 'first_name'],
    'bad email' => [['email' => 'not-an-email'], 'email'],
    'unknown status' => [['status' => 'retired'], 'status'],
    'local id not a number' => [['local_id' => 'abc'], 'local_id'],
]);

test('an id that is not a UUID is not found', function () {
    sendEaziHrRecord(eaziHrSyncRecord(), id: '01JEMP00000000000000000042')->assertNotFound();
});

test('a request without a valid token for this organisation is refused before anything is stored', function (Closure $token) {
    $this->putJson(eaziHrSyncUrl(), eaziHrSyncRecord(), array_filter(['Authorization' => $token()]))->assertUnauthorized();

    expect(Staff::query()->where('eazi_hr_id', EAZI_HR_SYNC_ID)->exists())->toBeFalse();
})->with([
    'no token' => [fn() => null],
    'not a token' => [fn() => 'Bearer not-a-jwt'],
    'another organisation' => [fn() => 'Bearer ' . eaziHrSyncToken(audience: [EAZI_HR_SYNC_CLIENT, 'flow-ledger|nobody'])],
    'another product' => [fn() => 'Bearer ' . eaziHrSyncToken(audience: [EAZI_HR_SYNC_CLIENT, 'biz-soft|' . test()->tenant->idp_tenant_id])],
    'forged signature' => [fn() => 'Bearer ' . eaziHrSyncToken(forged: true)],
    'a user token' => [fn() => 'Bearer ' . eaziHrSyncToken(claims: ['tenant_id' => 'x'])],
]);

test('a key lookup that fails once does not block that key afterwards', function () {
    $this->mock(SsoClientService::class)->shouldReceive('getIdpPublicKeyPem')
        ->andThrow(new RuntimeException('IAM is unreachable.'))->once()
        ->shouldReceive('getIdpPublicKeyPem')->andReturn(eaziHrSyncKeys()['public']);

    sendEaziHrRecord(eaziHrSyncRecord(), eaziHrSyncToken(forged: true))->assertUnauthorized();

    sendEaziHrRecord(eaziHrSyncRecord())->assertOk()->assertJsonPath('applied', true);
});

test('another client is refused', function () {
    sendEaziHrRecord(eaziHrSyncRecord(), eaziHrSyncToken(client: 'some-other-app'))->assertForbidden();

    expect(Staff::query()->where('eazi_hr_id', EAZI_HR_SYNC_ID)->exists())->toBeFalse();
});

test('nothing is accepted when the server has no Eazi HR client', function () {
    config(['eazi-hr.client_id' => '']);

    sendEaziHrRecord(eaziHrSyncRecord())->assertForbidden();
});

test('an organisation that has not switched the sync on refuses records', function () {
    app(SettingsService::class)->setEaziHrStaffSyncEnabled(false);

    sendEaziHrRecord(eaziHrSyncRecord())->assertForbidden();

    expect(Staff::query()->where('eazi_hr_id', EAZI_HR_SYNC_ID)->exists())->toBeFalse();
});

test('a suspended organisation refuses records', function () {
    $this->tenant->forceFill(['is_suspended' => true])->save();

    sendEaziHrRecord(eaziHrSyncRecord())->assertForbidden();
});

test('the staff form keeps what Eazi HR manages but still changes the branch', function () {
    sendEaziHrRecord(eaziHrSyncRecord())->assertOk();
    $staff = Staff::query()->where('eazi_hr_id', EAZI_HR_SYNC_ID)->sole();
    $otherBranch = Branch::factory()->create(['level_id' => $this->level->id, 'parent_id' => $this->branch->id]);

    $this->actingAs($this->user)->put(route('staff.update', $staff), [
        'first_name' => 'Changed',
        'email' => 'changed@example.com',
        'branch_id' => $otherBranch->id,
    ])->assertSessionHasNoErrors();

    $staff->refresh();
    expect($staff->first_name)->toBe('Ama')
        ->and($staff->email)->toBe('ama.mensah@example.com')
        ->and($staff->branch_id)->toBe($otherBranch->id);
});

test('a staff member Eazi HR manages cannot be deleted in Flow Ledger', function () {
    sendEaziHrRecord(eaziHrSyncRecord())->assertOk();
    $staff = Staff::query()->where('eazi_hr_id', EAZI_HR_SYNC_ID)->sole();

    $this->actingAs($this->user)->delete(route('staff.destroy', $staff))->assertForbidden();

    expect($staff->fresh()->trashed())->toBeFalse();
});

test('the settings page switches the sync on and off', function () {
    app(SettingsService::class)->setEaziHrStaffSyncEnabled(false);

    $this->actingAs($this->user)->put(route('settings.update'), ['eazi_hr_staff_sync' => '1'])->assertSessionHasNoErrors();
    expect(app(SettingsService::class)->isEaziHrStaffSyncEnabled())->toBeTrue();

    $this->actingAs($this->user)->put(route('settings.update'), ['eazi_hr_staff_sync' => '0'])->assertSessionHasNoErrors();
    expect(app(SettingsService::class)->isEaziHrStaffSyncEnabled())->toBeFalse();
});

test('suspended or terminated staff cannot start or submit a payment request', function (string $status) {
    $staff = Staff::factory()->withUser($this->user)->withBranch($this->branch)->create(['employment_status' => $status, 'eazi_hr_id' => EAZI_HR_SYNC_ID, 'eazi_hr_version' => 1]);
    $draft = PaymentRequest::factory()->expense()->create(['status' => 'draft', 'branch_id' => $this->branch->id, 'staff_id' => $staff->id]);

    $this->actingAs($this->user)->get(route('payment-requests.create'))
        ->assertRedirect(route('payment-requests.index'))->assertSessionHas('error');
    $this->actingAs($this->user)->post(route('payment-requests.store'), [
        'type' => 'advance',
        'items' => [['description' => 'Transport', 'amount' => '150.00']],
    ])->assertSessionHas('error');
    $this->actingAs($this->user)->post(route('payment-requests.submit', $draft))->assertSessionHas('error');

    expect($draft->fresh()->status)->toBe('draft')
        ->and(PaymentRequest::query()->where('staff_id', $staff->id)->count())->toBe(1)
        ->and(app(UssdAdvanceService::class)->problem($this->user->fresh()))->toBe(UssdAdvanceProblem::NotActive);
})->with(['suspended', 'terminated']);

test('Eazi HR\'s employment status stops applying once the link is off', function () {
    Staff::factory()->withUser($this->user)->withBranch($this->branch)->create(['employment_status' => 'terminated', 'eazi_hr_id' => EAZI_HR_SYNC_ID, 'eazi_hr_version' => 1]);
    app(SettingsService::class)->setEaziHrStaffSyncEnabled(false);

    expect(app(UssdAdvanceService::class)->problem($this->user->fresh()))->not->toBe(UssdAdvanceProblem::NotActive)
        ->and($this->user->fresh()->staffProfile?->isManagedByEaziHr())->toBeFalse();
});

function eaziHrStateUrl(): string
{
    return 'http://' . config('app.central_url') . '/api/v1/integrations/eazi-hr/state';
}

function putEaziHrState(string $state): Illuminate\Testing\TestResponse
{
    return test()->putJson(eaziHrStateUrl(), ['state' => $state], ['Authorization' => 'Bearer ' . eaziHrSyncToken()]);
}

test('Eazi HR reads and sets the link\'s state', function () {
    $this->getJson(eaziHrStateUrl(), ['Authorization' => 'Bearer ' . eaziHrSyncToken()])->assertOk()->assertJsonPath('data.state', 'adopting');

    putEaziHrState('syncing')->assertOk()->assertJsonPath('data.state', 'syncing')->assertJsonStructure(['data' => ['state', 'changed_at']]);

    expect(app(SettingsService::class)->getEaziHrStaffSync()['state'])->toBe(EaziHrSyncState::Syncing);
});

test('setting the current state again changes nothing', function () {
    $changedAt = putEaziHrState('syncing')->json('data.changed_at');
    $this->travel(5)->minutes();

    putEaziHrState('syncing')->assertOk()->assertJsonPath('data.changed_at', $changedAt);
});

test('syncing cannot go back to adopting', function () {
    putEaziHrState('syncing')->assertOk();

    putEaziHrState('adopting')->assertStatus(409)->assertJsonPath('code', 'invalid_transition');
    putEaziHrState('off')->assertOk()->assertJsonPath('data.state', 'off');
});

test('the link cannot sync while staff are neither linked nor kept out', function () {
    $unlinked = Staff::factory()->create();

    putEaziHrState('syncing')->assertStatus(409)->assertJsonPath('code', 'import_required');

    $unlinked->forceFill(['eazi_hr_kept_out' => true])->save();
    putEaziHrState('syncing')->assertOk();
});

test('an unknown state is refused', function () {
    putEaziHrState('paused')->assertUnprocessable()->assertJsonValidationErrors('state');
});

test('the state cannot be read or set while the organisation\'s switch is off', function () {
    app(SettingsService::class)->setEaziHrStaffSyncEnabled(false);

    putEaziHrState('syncing')->assertForbidden();
    $this->getJson(eaziHrStateUrl(), ['Authorization' => 'Bearer ' . eaziHrSyncToken()])->assertForbidden();
});

test('switching the organisation\'s switch off and on keeps the state Eazi HR set', function () {
    putEaziHrState('syncing')->assertOk();

    app(SettingsService::class)->setEaziHrStaffSyncEnabled(false);
    expect(app(App\Services\EaziHr\EaziHrConnection::class)->state())->toBe(EaziHrSyncState::Off);

    app(SettingsService::class)->setEaziHrStaffSyncEnabled(true);
    expect(app(App\Services\EaziHr\EaziHrConnection::class)->state())->toBe(EaziHrSyncState::Syncing);
});

test('staff cannot be added or imported here while the organisation hires in Eazi HR', function () {
    putEaziHrState('syncing')->assertOk();
    $department = Department::factory()->create();
    $position = Position::factory()->create();

    $this->actingAs($this->user)->get(route('staff.create'))->assertRedirect(route('staff.index'))->assertSessionHas('error');
    $this->actingAs($this->user)->get(route('staff.import'))->assertRedirect(route('staff.index'))->assertSessionHas('error');
    $this->actingAs($this->user)->post(route('staff.store'), [
        'first_name' => 'Kofi',
        'last_name' => 'Boateng',
        'department_id' => $department->id,
        'position_id' => $position->id,
    ])->assertRedirect(route('staff.index'))->assertSessionHas('error');

    expect(Staff::query()->where('first_name', 'Kofi')->exists())->toBeFalse();
    $this->actingAs($this->user)->get(route('staff.index'))->assertInertia(fn(Inertia\Testing\AssertableInertia $page) => $page->where('hiresInEaziHr', true));

    sendEaziHrRecord(eaziHrSyncRecord())->assertOk();
});

test('the staff import refuses every row while the organisation hires in Eazi HR', function () {
    putEaziHrState('syncing')->assertOk();

    $result = app(App\Services\StaffImportService::class)->import(Illuminate\Http\UploadedFile::fake()->create('staff.xlsx'), $this->user);

    expect($result->imported)->toBe(0)->and($result->errors)->toBe([__('eazi_hr.errors.hire_in_eazi_hr')]);
});

test('staff can still be added while adopting', function () {
    $this->actingAs($this->user)->get(route('staff.create'))->assertOk();
    $this->actingAs($this->user)->get(route('staff.index'))->assertInertia(fn(Inertia\Testing\AssertableInertia $page) => $page->where('hiresInEaziHr', false));
});

test('switching the link off makes linked staff editable again', function () {
    sendEaziHrRecord(eaziHrSyncRecord())->assertOk();
    $staff = Staff::query()->where('eazi_hr_id', EAZI_HR_SYNC_ID)->sole();
    putEaziHrState('off')->assertOk();

    $this->actingAs($this->user)->put(route('staff.update', $staff), [
        'first_name' => 'Changed',
        'last_name' => $staff->last_name,
        'department_id' => $staff->department_id,
        'position_id' => $staff->position_id,
        'branch_id' => $this->branch->id,
    ])->assertSessionHasNoErrors();

    expect($staff->fresh()->first_name)->toBe('Changed')
        ->and($staff->fresh()->eazi_hr_id)->toBe(EAZI_HR_SYNC_ID);
});

test('the settings page shows the link\'s state and the staff not in Eazi HR yet', function () {
    Staff::factory()->count(2)->create();

    $this->actingAs($this->user)->get(route('settings.index'))->assertInertia(fn(Inertia\Testing\AssertableInertia $page) => $page
        ->where('eaziHrState', 'adopting')
        ->where('eaziHrUnlinkedStaff', Staff::query()->whereNull('eazi_hr_id')->count()));
});

// ── Staff list and kept-out (section 3) ──────────────────────────────────

function eaziHrStaffListUrl(string|null $cursor = null): string
{
    return 'http://' . config('app.central_url') . '/api/v1/integrations/eazi-hr/employees' . ($cursor === null ? '' : '?cursor=' . urlencode($cursor));
}

function getEaziHrStaffList(string|null $cursor = null): Illuminate\Testing\TestResponse
{
    return test()->getJson(eaziHrStaffListUrl($cursor), ['Authorization' => 'Bearer ' . eaziHrSyncToken()]);
}

function putEaziHrKeptOut(int|string $localId, mixed $keptOut = true): Illuminate\Testing\TestResponse
{
    return test()->putJson('http://' . config('app.central_url') . "/api/v1/integrations/eazi-hr/employees/local/{$localId}/kept-out", ['kept_out' => $keptOut], ['Authorization' => 'Bearer ' . eaziHrSyncToken()]);
}

/**
 * Every row of every page of the staff list.
 *
 * @return list<array<string, mixed>>
 */
function allEaziHrStaffRows(): array
{
    $rows = [];
    $cursor = null;
    do {
        $page = getEaziHrStaffList($cursor)->assertOk()->json();
        $rows = [...$rows, ...$page['data']];
        $cursor = $page['next_cursor'];
    } while ($cursor !== null);

    return $rows;
}

test('the staff list shows every staff member with the contract fields, removed ones included', function () {
    $department = Department::factory()->create(['name' => 'Finance']);
    $position = Position::factory()->create(['name' => 'Accounts Officer']);
    $local = Staff::factory()->create([
        'first_name' => 'Ama', 'last_name' => 'Mensah', 'email' => 'ama.list@example.com', 'phone' => '+233244000000',
        'department_id' => $department->id, 'position_id' => $position->id, 'branch_id' => null,
    ]);
    $linked = Staff::factory()->create(['eazi_hr_id' => EAZI_HR_OTHER_ID, 'eazi_hr_version' => 3, 'employment_status' => EmploymentStatus::Suspended]);
    $removed = Staff::factory()->create();
    $removed->delete();
    $position->delete();

    $rows = collect(allEaziHrStaffRows())->keyBy('local_id');

    expect($rows[(string) $local->id])->toBe([
        'local_id' => (string) $local->id,
        'eazi_hr_id' => null,
        'eazi_hr_version' => null,
        'kept_out' => false,
        'staff_number' => null,
        'first_name' => 'Ama',
        'last_name' => 'Mensah',
        'email' => 'ama.list@example.com',
        'phone' => '+233244000000',
        'department' => 'Finance',
        'position' => 'Accounts Officer',
        'branch' => null,
        'hired_on' => null,
        'terminated_on' => null,
        'status' => 'active',
        'removed' => false,
        'updated_at' => $local->updated_at->toIso8601String(),
    ])
        ->and($rows[(string) $linked->id])->toMatchArray(['eazi_hr_id' => EAZI_HR_OTHER_ID, 'eazi_hr_version' => 3, 'status' => 'suspended'])
        ->and($rows[(string) $removed->id]['removed'])->toBeTrue()
        ->and($rows->count())->toBe(Staff::withTrashed()->count());
});

test('the staff list is paged 200 at a time in local id order', function () {
    Staff::factory()->count(App\Http\Controllers\Api\EaziHr\EaziHrStaffListController::PER_PAGE + 3)->create();

    $first = getEaziHrStaffList()->assertOk();
    $ids = array_map('intval', array_column(allEaziHrStaffRows(), 'local_id'));
    $sorted = $ids;
    sort($sorted);

    expect($first->json('data'))->toHaveCount(App\Http\Controllers\Api\EaziHr\EaziHrStaffListController::PER_PAGE)
        ->and($first->json('next_cursor'))->toBeString()
        ->and($ids)->toBe($sorted)
        ->and(count(array_unique($ids)))->toBe(Staff::withTrashed()->count());
});

test('the staff list answers while syncing and is refused while off', function () {
    app(SettingsService::class)->setEaziHrSyncState(EaziHrSyncState::Syncing, now()->toIso8601String());
    getEaziHrStaffList()->assertOk();

    app(SettingsService::class)->setEaziHrSyncState(EaziHrSyncState::Off, now()->toIso8601String());
    getEaziHrStaffList()->assertStatus(409)->assertJsonPath('code', 'not_connected');
});

test('the staff list needs Eazi HR\'s token', function () {
    $this->getJson(eaziHrStaffListUrl())->assertUnauthorized();
    $this->getJson(eaziHrStaffListUrl(), ['Authorization' => 'Bearer ' . eaziHrSyncToken(client: 'someone-else', audience: ['someone-else', 'flow-ledger|' . $this->tenant->idp_tenant_id])])->assertForbidden();
});

test('a staff member is kept out and let back in', function () {
    $staff = Staff::factory()->create();

    putEaziHrKeptOut($staff->id)->assertOk()->assertJsonPath('data.local_id', (string) $staff->id)->assertJsonPath('data.kept_out', true);
    expect($staff->refresh()->eazi_hr_kept_out)->toBeTrue();

    putEaziHrKeptOut($staff->id, false)->assertOk()->assertJsonPath('data.kept_out', false);
    expect($staff->refresh()->eazi_hr_kept_out)->toBeFalse();
});

test('a removed staff member can be kept out, and one Eazi HR keeps cannot', function () {
    $removed = Staff::factory()->create();
    $removed->delete();
    $linked = Staff::factory()->create(['eazi_hr_id' => EAZI_HR_OTHER_ID, 'eazi_hr_version' => 1]);

    putEaziHrKeptOut($removed->id)->assertOk()->assertJsonPath('data.removed', true)->assertJsonPath('data.kept_out', true);
    putEaziHrKeptOut($linked->id)->assertStatus(409)->assertJsonPath('code', 'already_linked');

    expect($linked->refresh()->eazi_hr_kept_out)->toBeFalse();
});

test('kept-out refuses an unknown id, a bad value, and an organisation that is off', function () {
    $staff = Staff::factory()->create();

    putEaziHrKeptOut(999999)->assertStatus(409)->assertJsonPath('code', 'local_record_missing');
    putEaziHrKeptOut('abc')->assertNotFound();
    putEaziHrKeptOut($staff->id, 'perhaps')->assertUnprocessable()->assertJsonValidationErrors('kept_out');

    app(SettingsService::class)->setEaziHrSyncState(EaziHrSyncState::Off, now()->toIso8601String());
    putEaziHrKeptOut($staff->id)->assertStatus(409)->assertJsonPath('code', 'not_connected');
    expect($staff->refresh()->eazi_hr_kept_out)->toBeFalse();
});

test('once every unlinked staff member is kept out, syncing can start', function () {
    Staff::factory()->count(2)->create();
    Staff::query()->whereNull('eazi_hr_id')->get()->each(fn(Staff $staff) => putEaziHrKeptOut($staff->id)->assertOk());

    $this->putJson('http://' . config('app.central_url') . '/api/v1/integrations/eazi-hr/state', ['state' => 'syncing'], ['Authorization' => 'Bearer ' . eaziHrSyncToken()])
        ->assertOk()
        ->assertJsonPath('data.state', 'syncing');
});

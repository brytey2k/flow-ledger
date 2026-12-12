<?php

declare(strict_types=1);

namespace App\Models\Tenant;

use App\Enums\Tenant\StaffStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property string $first_name
 * @property string $last_name
 * @property string|null $staff_number
 * @property string|null $email
 * @property string|null $phone
 * @property int $department_id
 * @property int $position_id
 * @property int|null $user_id
 * @property int|null $branch_id
 * @property StaffStatus $status
 * @property \Illuminate\Support\Carbon|null $hired_on
 * @property \Illuminate\Support\Carbon|null $terminated_on
 * @property string|null $eazi_hr_id eazi-hr's ULID for this employee, once linked
 * @property int|null $eazi_hr_version the version of the last eazi-hr write applied
 * @property \Illuminate\Support\Carbon|null $deleted_at
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read Department|null $department
 * @property-read Position|null $position
 * @property-read User|null $user
 * @property-read Branch|null $branch
 * @property-read \Illuminate\Database\Eloquent\Collection<int, PayrollDeductionRequest> $payrollDeductionRequests
 */
class Staff extends Model
{
    /** @use HasFactory<\Database\Factories\Tenant\StaffFactory> */
    use HasFactory;
    use SoftDeletes;

    /** @var list<string> */
    protected $fillable = [
        'first_name', 'last_name', 'staff_number', 'email', 'phone', 'department_id', 'position_id', 'user_id', 'branch_id',
        'status', 'hired_on', 'terminated_on', 'eazi_hr_id', 'eazi_hr_version',
    ];

    /** @var array<string, mixed> */
    protected $attributes = ['status' => 'active'];

    /** The fields eazi-hr owns once a staff member is linked to it; they cannot be changed here. */
    public const array EAZI_HR_FIELDS = ['first_name', 'last_name', 'staff_number', 'email', 'phone', 'department_id', 'position_id', 'branch_id', 'status', 'hired_on', 'terminated_on'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => StaffStatus::class,
            'hired_on' => 'date',
            'terminated_on' => 'date',
            'eazi_hr_version' => 'integer',
        ];
    }

    /** Whether eazi-hr is the system of record for this staff member. */
    public function isLinkedToEaziHr(): bool
    {
        return $this->eazi_hr_id !== null;
    }

    /** Whether the staff member may raise new payment requests. */
    public function isActive(): bool
    {
        return $this->status === StaffStatus::Active;
    }

    /** @return HasMany<PayrollDeductionRequest, $this> */
    public function payrollDeductionRequests(): HasMany
    {
        return $this->hasMany(PayrollDeductionRequest::class);
    }

    /** @return BelongsTo<Department, $this> */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /** @return BelongsTo<Position, $this> */
    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Branch, $this> */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function getFullNameAttribute(): string
    {
        return "{$this->first_name} {$this->last_name}";
    }
}

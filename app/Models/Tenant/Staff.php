<?php

declare(strict_types=1);

namespace App\Models\Tenant;

use App\Enums\Tenant\EmploymentStatus;
use App\Services\EaziHr\EaziHrConnection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property string $first_name
 * @property string $last_name
 * @property string|null $email
 * @property string|null $phone
 * @property int $department_id
 * @property int $position_id
 * @property int|null $user_id
 * @property int|null $branch_id
 * @property string|null $eazi_hr_id Eazi HR's id for this staff member, once Eazi HR sends their record
 * @property int|null $eazi_hr_version
 * @property bool $eazi_hr_kept_out a staff member the organisation chose not to bring into Eazi HR
 * @property EmploymentStatus $employment_status
 * @property \Illuminate\Support\Carbon|null $deleted_at
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read Department|null $department
 * @property-read Position|null $position
 * @property-read User|null $user
 * @property-read Branch|null $branch
 */
class Staff extends Model
{
    /** @use HasFactory<\Database\Factories\Tenant\StaffFactory> */
    use HasFactory;
    use SoftDeletes;

    /** @var list<string> */
    protected $fillable = [
        'first_name', 'last_name', 'email', 'phone', 'department_id', 'position_id', 'user_id', 'branch_id',
        'eazi_hr_id', 'eazi_hr_version', 'eazi_hr_kept_out', 'employment_status',
    ];

    /** @var array<string, mixed> */
    protected $attributes = ['employment_status' => 'active'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['eazi_hr_version' => 'integer',
            'eazi_hr_kept_out' => 'boolean', 'employment_status' => EmploymentStatus::class];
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

    /** Whether Eazi HR keeps this staff member's details, which are then only changed there. */
    /**
     * Whether Eazi HR keeps this staff member's details, which are then read-only here: one it linked, while the
     * organisation is adopting or syncing. Switching the link off hands them back.
     */
    public function isManagedByEaziHr(): bool
    {
        return $this->eazi_hr_id !== null && app(EaziHrConnection::class)->managesLinkedStaff();
    }

    /** Whether the staff member may raise payment requests: Eazi HR's employment status applies while it manages them. */
    public function isActive(): bool
    {
        return ! $this->isManagedByEaziHr() || $this->employment_status === EmploymentStatus::Active;
    }

    public function getFullNameAttribute(): string
    {
        return "{$this->first_name} {$this->last_name}";
    }
}

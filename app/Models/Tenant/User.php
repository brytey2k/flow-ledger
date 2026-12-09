<?php

declare(strict_types=1);

namespace App\Models\Tenant;

use App\Enums\Tenant\UserStatus;
use App\Models\Concerns\HasMfa;
use App\Notifications\WelcomeNotification;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Notifications\Notification;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property int $id
 * @property string $first_name
 * @property string $last_name
 * @property string $email
 * @property string|null $oidc_sub
 * @property bool $is_oidc_user
 * @property \Illuminate\Support\Carbon|null $email_verified_at
 * @property string|null $locale
 * @property string $password
 * @property string|null $remember_token
 * @property int $branch_id
 * @property int $operational_branch_id
 * @property UserStatus $status
 * @property \Illuminate\Support\Carbon|null $invited_at
 * @property int|null $invited_by
 * @property \Illuminate\Support\Carbon|null $activated_at
 * @property string|null $mfa_secret
 * @property \Illuminate\Support\Carbon|null $mfa_confirmed_at
 * @property int|null $mfa_last_used_step
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property \Illuminate\Support\Carbon|null $deleted_at
 * @property-read Branch|null $branch
 * @property-read Branch $operationalBranch
 *
 * @method static \Database\Factories\Tenant\UserFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User withTrashed(bool $withTrashed = true)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User withoutTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User permission($permissions, $without = false)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User role($roles, $guard = null, $without = false)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User withoutPermission($permissions)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User withoutRole($roles, $guard = null)
 *
 * @mixin \Eloquent
 */
class User extends Authenticatable implements HasLocalePreference, MustVerifyEmail
{
    /** @use HasFactory<\Database\Factories\Tenant\UserFactory> */
    use HasFactory;
    use HasMfa;
    use HasRoles;
    use Notifiable;
    use SoftDeletes;

    protected $fillable = [
        'first_name',
        'last_name',
        'email',
        'oidc_sub',
        'is_oidc_user',
        'password',
        'locale',
        'branch_id',
        'operational_branch_id',
        'status',
        'invited_at',
        'invited_by',
        'activated_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_oidc_user' => 'boolean',
            'status' => UserStatus::class,
            'invited_at' => 'datetime',
            'activated_at' => 'datetime',
        ];
    }

    protected static function mfaRecoveryCodeModel(): string
    {
        return UserMfaRecoveryCode::class;
    }

    public function getNameAttribute(): string
    {
        return "{$this->first_name} {$this->last_name}";
    }

    /** @return BelongsTo<Branch, $this> */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /** @return BelongsTo<Branch, $this> */
    public function operationalBranch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'operational_branch_id');
    }

    /** @return HasOne<Staff, $this> */
    public function staffProfile(): HasOne
    {
        return $this->hasOne(Staff::class);
    }

    public function isStaff(): bool
    {
        return $this->staffProfile()->exists();
    }

    public function isActive(): bool
    {
        return $this->status === UserStatus::Active;
    }

    /** @param Builder<User> $query */
    public function scopeActive(Builder $query): void
    {
        $query->where('status', UserStatus::Active);
    }

    public function routeNotificationForMail(Notification|null $notification = null): string|null
    {
        if ($notification instanceof WelcomeNotification) {
            return $this->email;
        }

        return $this->isActive() ? $this->email : null;
    }

    public function preferredLocale(): string|null
    {
        return $this->locale;
    }

    // Pins Spatie Permission to 'web' so role lookups always hit the right guard_name
    // regardless of which guard is currently active (e.g. 'iam_jwt' for API requests).
    public function guardName(): string
    {
        return 'web';
    }

}

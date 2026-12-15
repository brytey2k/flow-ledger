<?php

declare(strict_types=1);

namespace App\Models\Landlord;

use App\Models\Tenant;
use Database\Factories\Landlord\PhoneAccountFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

/**
 * A phone number linked to a tenant's user, with the PIN they enter when they dial in. The tenant's staff list stays the
 * source of the number (see App\Services\PhoneAccountService::currentUser()).
 *
 * An activated number is not proof of identity anywhere else: whoever controls a tenant's USSD code could fake it.
 *
 * @property int $id
 * @property string $tenant_id
 * @property int $user_id the user's id in the tenant's database
 * @property string $phone
 * @property string $pin the hash, encrypted at rest: a 4-digit PIN's hash alone would be quickly guessed
 * @property int $failed_pin_attempts
 * @property \Carbon\Carbon|null $locked_at
 * @property string|null $activation_code hashed
 * @property \Carbon\Carbon|null $activation_expires_at
 * @property int $activation_attempts
 * @property \Carbon\Carbon|null $activated_at
 * @property-read Tenant $tenant
 */
class PhoneAccount extends Model
{
    use CentralConnection;

    /** @use HasFactory<PhoneAccountFactory> */
    use HasFactory;

    public const int MAX_PIN_ATTEMPTS = 5;

    public const int MAX_ACTIVATION_ATTEMPTS = 5;

    protected $fillable = [
        'tenant_id',
        'user_id',
        'phone',
        'pin',
        'failed_pin_attempts',
        'locked_at',
        'activation_code',
        'activation_expires_at',
        'activation_attempts',
        'activated_at',
    ];

    protected $hidden = ['pin', 'activation_code'];

    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'pin' => 'encrypted',
            'failed_pin_attempts' => 'integer',
            'locked_at' => 'datetime',
            'activation_expires_at' => 'datetime',
            'activation_attempts' => 'integer',
            'activated_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Tenant, $this> */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function isActivated(): bool
    {
        return $this->activated_at !== null;
    }

    public function isLocked(): bool
    {
        return $this->locked_at !== null || $this->failed_pin_attempts >= self::MAX_PIN_ATTEMPTS;
    }

    /** Whether the code shown on the web can still be dialled in. */
    public function isAwaitingActivation(): bool
    {
        return $this->activation_code !== null
            && $this->activation_expires_at !== null
            && $this->activation_expires_at->isFuture()
            && $this->activation_attempts < self::MAX_ACTIVATION_ATTEMPTS;
    }
}

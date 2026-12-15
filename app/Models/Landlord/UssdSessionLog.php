<?php

declare(strict_types=1);

namespace App\Models\Landlord;

use App\Enums\UssdSessionOutcome;
use App\Services\Ussd\UssdSession;
use Database\Factories\Landlord\UssdSessionLogFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

/**
 * One USSD session, for counting usage. It never holds a phone number or anything the caller typed.
 *
 * @property int $id
 * @property int|null $ussd_channel_id
 * @property string|null $tenant_id null until the caller's tenant is known
 * @property UssdSessionOutcome|null $outcome null while the session is open
 * @property \Carbon\Carbon $started_at
 * @property \Carbon\Carbon $last_activity_at
 */
class UssdSessionLog extends Model
{
    use CentralConnection;

    /** @use HasFactory<UssdSessionLogFactory> */
    use HasFactory;

    public $timestamps = false;

    protected $fillable = ['ussd_channel_id', 'tenant_id', 'outcome', 'started_at', 'last_activity_at'];

    protected function casts(): array
    {
        return [
            'outcome' => UssdSessionOutcome::class,
            'started_at' => 'datetime',
            'last_activity_at' => 'datetime',
        ];
    }

    /** Closes the sessions nobody finished: the caller hung up or the network dropped them. */
    public static function markDropped(): int
    {
        return self::query()
            ->whereNull('outcome')
            ->where('last_activity_at', '<', now()->subSeconds(UssdSession::LIFETIME_SECONDS))
            ->update(['outcome' => UssdSessionOutcome::Dropped]);
    }
}

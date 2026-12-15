<?php

declare(strict_types=1);

namespace App\Models\Landlord;

use App\Enums\UssdProvider;
use Database\Factories\Landlord\UssdChannelFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

/**
 * A USSD code people dial: a tenant's own, or a shared one Flow Ledger pays for.
 *
 * @property int $id
 * @property string|null $tenant_id the tenant that owns the code; null for a shared code
 * @property string $name
 * @property UssdProvider $provider
 * @property string $service_code what people dial, such as *928*624#
 * @property string|null $provider_user_id the id the provider sends with every request
 * @property string $token_hash
 * @property list<string> $allowed_ips empty allows every address
 * @property bool $is_active
 * @property \Carbon\Carbon|null $created_at
 * @property \Carbon\Carbon|null $updated_at
 */
class UssdChannel extends Model
{
    use CentralConnection;

    /** @use HasFactory<UssdChannelFactory> */
    use HasFactory;

    protected $fillable = ['tenant_id', 'name', 'provider', 'service_code', 'provider_user_id', 'token_hash', 'allowed_ips', 'is_active'];

    protected $hidden = ['token_hash'];

    protected $attributes = ['allowed_ips' => '[]', 'is_active' => false];

    protected function casts(): array
    {
        return [
            'provider' => UssdProvider::class,
            'allowed_ips' => 'array',
            'is_active' => 'boolean',
        ];
    }
}

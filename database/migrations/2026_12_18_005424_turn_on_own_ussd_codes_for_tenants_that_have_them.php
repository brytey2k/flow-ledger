<?php

declare(strict_types=1);

use App\Features\UssdOwnCodes;
use App\Models\Tenant;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Laravel\Pennant\Feature;

/*
 * A tenant's own USSD codes became an add-on with a flag of their own (UssdOwnCodes). Tenants that already have codes
 * keep dialling them.
 */
return new class extends Migration {
    public function up(): void
    {
        $tenantIds = DB::table('ussd_channels')->whereNotNull('tenant_id')->distinct()->pluck('tenant_id');

        Tenant::query()->whereIn('id', $tenantIds)->each(static function (Tenant $tenant): void {
            Feature::for($tenant)->activate(UssdOwnCodes::class);
        });
    }

    public function down(): void
    {
        Feature::purge(UssdOwnCodes::class);
    }
};

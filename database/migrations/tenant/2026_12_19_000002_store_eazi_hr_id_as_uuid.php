<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Eazi HR's ids are UUID v7 from contract v2 on (its docs/integrations/sibling-apps.md, section 1). A v1 link holds a
 * ULID, which is no UUID: it is dropped, and Eazi HR links that staff member again by Flow Ledger's own id. No
 * organisation was linked the v1 way in production.
 */
return new class extends Migration {
    public function up(): void
    {
        DB::table('staff')->whereNotNull('eazi_hr_id')
            ->whereRaw("eazi_hr_id !~* '^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$'")
            ->update(['eazi_hr_id' => null, 'eazi_hr_version' => null]);

        DB::statement('ALTER TABLE staff ALTER COLUMN eazi_hr_id TYPE uuid USING eazi_hr_id::uuid');

        Schema::table('staff', function (Blueprint $table): void {
            // A staff member the organisation chose not to bring into Eazi HR: kept as it is, and editable here.
            $table->boolean('eazi_hr_kept_out')->default(false)->after('eazi_hr_version');
        });
    }

    public function down(): void
    {
        Schema::table('staff', function (Blueprint $table): void {
            $table->dropColumn('eazi_hr_kept_out');
        });

        DB::statement('ALTER TABLE staff ALTER COLUMN eazi_hr_id TYPE varchar(36) USING eazi_hr_id::text');
    }
};

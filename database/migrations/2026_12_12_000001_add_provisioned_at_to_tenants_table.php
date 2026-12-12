<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Mark when a tenant finished provisioning (database, schema, seed data and
     * domain), so a tenant left half-built by a failed attempt can be told apart
     * from a working one.
     */
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table): void {
            $table->timestamp('provisioned_at')->nullable();
        });

        // Backfill: every tenant that predates this column counts as provisioned,
        // so it can never be mistaken for a half-built one and discarded.
        DB::statement('UPDATE tenants SET provisioned_at = COALESCE(created_at, CURRENT_TIMESTAMP)');
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table): void {
            $table->dropColumn('provisioned_at');
        });
    }
};

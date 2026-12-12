<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Staff employment status, and the link to eazi-hr, the system of record for employees when its integration is on:
 * eazi-hr's ULID and the version of its last write applied, so older or repeated writes are ignored.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('staff', static function (Blueprint $table): void {
            $table->string('staff_number', 50)->nullable()->after('last_name');
            $table->string('status', 20)->default('active')->after('branch_id');
            $table->date('hired_on')->nullable()->after('status');
            $table->date('terminated_on')->nullable()->after('hired_on');
            $table->string('eazi_hr_id', 26)->nullable()->unique()->after('terminated_on');
            $table->unsignedBigInteger('eazi_hr_version')->nullable()->after('eazi_hr_id');
        });

        DB::statement("ALTER TABLE staff ADD CONSTRAINT staff_status_check CHECK (status IN ('active', 'suspended', 'terminated'))");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE staff DROP CONSTRAINT IF EXISTS staff_status_check');

        Schema::table('staff', static function (Blueprint $table): void {
            $table->dropUnique(['eazi_hr_id']);
            $table->dropColumn(['staff_number', 'status', 'hired_on', 'terminated_on', 'eazi_hr_id', 'eazi_hr_version']);
        });
    }
};

<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Staff records Eazi HR keeps for this organisation: its id for the staff member, the version of the record last
 * applied (an older or repeated one is ignored), and the employment status it sends. Staff added in Flow Ledger itself
 * have no Eazi HR id and stay active.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('staff', static function (Blueprint $table): void {
            $table->string('eazi_hr_id', 26)->nullable()->unique();
            $table->unsignedInteger('eazi_hr_version')->nullable();
            $table->string('employment_status', 20)->default('active');
        });
    }

    public function down(): void
    {
        Schema::table('staff', static function (Blueprint $table): void {
            $table->dropColumn(['eazi_hr_id', 'eazi_hr_version', 'employment_status']);
        });
    }
};

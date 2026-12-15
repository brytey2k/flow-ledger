<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/* Changes to Flow Ledger's own shared USSD codes belong to no tenant. */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('landlord_audit_logs', static function (Blueprint $table): void {
            $table->string('tenant_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('landlord_audit_logs', static function (Blueprint $table): void {
            $table->string('tenant_id')->nullable(false)->change();
        });
    }
};

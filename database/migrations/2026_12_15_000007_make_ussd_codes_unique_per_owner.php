<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/* Nobody proves a code is theirs, so one tenant adding it must not stop its real owner. Calls are told apart by URL. */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('ussd_channels', static function (Blueprint $table): void {
            $table->dropUnique(['provider', 'service_code']);
            $table->unique(['provider', 'tenant_id', 'service_code']);
        });
    }

    public function down(): void
    {
        Schema::table('ussd_channels', static function (Blueprint $table): void {
            $table->dropUnique(['provider', 'tenant_id', 'service_code']);
            $table->unique(['provider', 'service_code']);
        });
    }
};

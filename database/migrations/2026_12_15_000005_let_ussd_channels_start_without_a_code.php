<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/* The provider needs the callback URL before it gives out the code, so a channel exists before its code is known. */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('ussd_channels', static function (Blueprint $table): void {
            $table->string('service_code', 30)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('ussd_channels', static function (Blueprint $table): void {
            $table->string('service_code', 30)->nullable(false)->change();
        });
    }
};

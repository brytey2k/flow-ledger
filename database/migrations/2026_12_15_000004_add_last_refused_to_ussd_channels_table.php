<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('ussd_channels', static function (Blueprint $table): void {
            $table->string('last_refused_ip', 45)->nullable();
            $table->timestamp('last_refused_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('ussd_channels', static function (Blueprint $table): void {
            $table->dropColumn(['last_refused_ip', 'last_refused_at']);
        });
    }
};

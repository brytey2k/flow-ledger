<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/* The USSD session a request was made in. Unique, so one session can never create two requests. */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('payment_requests', static function (Blueprint $table): void {
            $table->string('ussd_session_id', 100)->nullable()->unique();
        });
    }

    public function down(): void
    {
        Schema::table('payment_requests', static function (Blueprint $table): void {
            $table->dropColumn('ussd_session_id');
        });
    }
};

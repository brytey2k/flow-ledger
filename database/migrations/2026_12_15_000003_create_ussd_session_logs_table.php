<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('ussd_session_logs', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('ussd_channel_id')->nullable()->constrained()->nullOnDelete();
            // Null until the caller's tenant is known. Not a foreign key, so the counts outlive a deleted tenant.
            $table->string('tenant_id')->nullable();
            $table->string('outcome', 30)->nullable();
            $table->timestamp('started_at');
            $table->timestamp('last_activity_at');

            $table->index(['ussd_channel_id', 'started_at']);
            $table->index(['tenant_id', 'started_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ussd_session_logs');
    }
};

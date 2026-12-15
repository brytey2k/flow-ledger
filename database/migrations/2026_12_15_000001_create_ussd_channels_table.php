<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('ussd_channels', static function (Blueprint $table): void {
            $table->id();
            // Null for a shared Flow Ledger code.
            $table->string('tenant_id')->nullable()->index();
            $table->string('name', 100);
            $table->string('provider', 30);
            $table->string('service_code', 30);
            $table->string('provider_user_id', 100)->nullable();
            $table->string('token_hash', 64)->unique();
            $table->json('allowed_ips')->default('[]');
            $table->boolean('is_active')->default(false);
            $table->timestamps();

            $table->unique(['provider', 'service_code']);
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnUpdate()->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ussd_channels');
    }
};

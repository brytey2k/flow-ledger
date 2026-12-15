<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('phone_accounts', static function (Blueprint $table): void {
            $table->id();
            $table->string('tenant_id');
            // The user's id in the tenant's own database, so it can't be a foreign key.
            $table->unsignedBigInteger('user_id');
            $table->string('phone', 20)->index();
            $table->text('pin');
            $table->unsignedSmallInteger('failed_pin_attempts')->default(0);
            $table->timestamp('locked_at')->nullable();
            $table->string('activation_code')->nullable();
            $table->timestamp('activation_expires_at')->nullable();
            $table->unsignedSmallInteger('activation_attempts')->default(0);
            $table->timestamp('activated_at')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'phone']);
            $table->unique(['tenant_id', 'user_id']);
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnUpdate()->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('phone_accounts');
    }
};

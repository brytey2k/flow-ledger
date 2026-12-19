<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/* The latest entitlements Eazi billing sent for each tenant: one row a tenant, replaced by each newer version. */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('tenant_entitlements', static function (Blueprint $table): void {
            $table->id();
            $table->string('tenant_id')->unique();
            $table->unsignedBigInteger('version');
            $table->string('status');
            $table->string('plan')->nullable();
            $table->json('features');
            $table->json('limits');
            $table->boolean('read_only')->default(false);
            $table->timestamp('trial_ends_at')->nullable();
            $table->date('current_period_end')->nullable();
            $table->date('data_deletion_due_on')->nullable();
            $table->timestamp('received_at');
            $table->timestamps();

            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnUpdate()->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_entitlements');
    }
};

<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Requests to eazi-hr to recover an unretired advance through payroll. Each is recorded here first and sent by a
 * queued job; its status is then read back from eazi-hr until it is rejected or recovered. At most one request per
 * advance may be open at a time.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('payroll_deduction_requests', static function (Blueprint $table): void {
            $table->id();
            // Sent to eazi-hr as the request's identity, so a repeated send never creates a second deduction.
            $table->ulid('external_id')->unique();
            $table->foreignId('staff_id')->constrained('staff')->restrictOnDelete();
            $table->foreignId('payment_request_id')->constrained('payment_requests')->restrictOnDelete();
            $table->decimal('amount', 15, 2);
            $table->string('currency', 10);
            $table->unsignedSmallInteger('installments')->default(1);
            $table->string('reason', 255);
            $table->string('reference', 100);
            $table->foreignId('requested_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 20)->default('queued');
            $table->decimal('recovered_amount', 15, 2)->default(0);
            $table->string('rejection_reason', 500)->nullable();
            $table->string('last_error', 500)->nullable();
            $table->unsignedInteger('attempts')->default(0);
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('last_polled_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'id']);
        });

        DB::statement("ALTER TABLE payroll_deduction_requests ADD CONSTRAINT payroll_deduction_requests_status_check CHECK (status IN ('queued', 'pending', 'accepted', 'recovering', 'recovered', 'rejected', 'failed'))");
        DB::statement("CREATE UNIQUE INDEX payroll_deduction_requests_one_open_per_advance ON payroll_deduction_requests (payment_request_id) WHERE status IN ('queued', 'pending', 'accepted', 'recovering')");
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_deduction_requests');
    }
};

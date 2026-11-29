<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * The latest reconciliation of one month's journals against Business: what each side holds, per currency and
 * per Business account, the differences found, and which set of differences people were last told about.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('ledger_reconciliations', function (Blueprint $table) {
            $table->id();
            $table->date('period')->unique();
            $table->string('status', 20);
            $table->jsonb('totals')->default('{}');
            $table->jsonb('account_totals')->default('[]');
            $table->jsonb('differences')->default('[]');
            $table->unsignedInteger('difference_count')->default(0);
            $table->unsignedInteger('corrected_count')->default(0);
            $table->unsignedInteger('unsent_count')->default(0);
            $table->unsignedBigInteger('as_of_sequence')->nullable();
            $table->string('error', 500)->nullable();
            $table->string('notified_fingerprint', 64)->nullable();
            $table->timestamp('ran_at');
            $table->timestamps();
        });

        DB::statement("ALTER TABLE ledger_reconciliations ADD CONSTRAINT ledger_reconciliations_status_check CHECK (status IN ('matched', 'differences', 'failed'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('ledger_reconciliations');
    }
};

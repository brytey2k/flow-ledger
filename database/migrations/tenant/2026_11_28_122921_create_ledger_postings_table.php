<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * The outbox of journals owed to the Business general ledger: one row per cash movement, written in the same
 * transaction as the movement itself, so a movement can never be recorded without its journal or the reverse.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('ledger_postings', function (Blueprint $table): void {
            $table->id();
            // Sent to Business as the journal's idempotency key. A UUID, so restoring an older backup can never
            // hand out an identity Business has already seen for a different journal.
            $table->string('external_id', 160)->unique();
            $table->string('kind', 20);
            $table->foreignId('reverses_posting_id')->nullable()->unique()->constrained('ledger_postings')->restrictOnDelete();
            $table->morphs('sourceable');
            $table->jsonb('source_snapshot');
            $table->jsonb('payload')->nullable();
            $table->string('status', 30)->default('pending');
            $table->uuid('receipt_id')->nullable()->unique();
            $table->string('journal_number', 100)->nullable();
            $table->string('error_code', 60)->nullable();
            $table->string('last_error', 500)->nullable();
            $table->unsignedInteger('attempts')->default(0);
            $table->timestamp('next_attempt_at')->nullable();
            $table->timestamp('posted_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'next_attempt_at', 'id']);
        });

        DB::statement("ALTER TABLE ledger_postings ADD CONSTRAINT ledger_postings_kind_check CHECK (kind IN ('entry', 'reversal'))");
        DB::statement("ALTER TABLE ledger_postings ADD CONSTRAINT ledger_postings_status_check CHECK (status IN ('awaiting_mapping', 'pending', 'received', 'posted', 'blocked', 'failed', 'rejected', 'reversed', 'conflict', 'invalid'))");
        DB::statement("ALTER TABLE ledger_postings ADD CONSTRAINT ledger_postings_reversal_check CHECK ((kind = 'reversal') = (reverses_posting_id IS NOT NULL))");
    }

    public function down(): void
    {
        Schema::dropIfExists('ledger_postings');
    }
};

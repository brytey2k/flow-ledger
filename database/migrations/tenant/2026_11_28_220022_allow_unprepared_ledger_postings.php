<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
 * Adds the `unprepared` status: a journal flow-ledger could not build, recorded so the cash movement still goes
 * through and the journal can be prepared again once the cause is fixed.
 */
return new class extends Migration {
    public function up(): void
    {
        DB::statement('ALTER TABLE ledger_postings DROP CONSTRAINT ledger_postings_status_check');
        DB::statement("ALTER TABLE ledger_postings ADD CONSTRAINT ledger_postings_status_check CHECK (status IN ('awaiting_mapping', 'pending', 'unprepared', 'received', 'posted', 'blocked', 'failed', 'rejected', 'reversed', 'conflict', 'invalid'))");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE ledger_postings DROP CONSTRAINT ledger_postings_status_check');
        DB::statement("ALTER TABLE ledger_postings ADD CONSTRAINT ledger_postings_status_check CHECK (status IN ('awaiting_mapping', 'pending', 'received', 'posted', 'blocked', 'failed', 'rejected', 'reversed', 'conflict', 'invalid'))");
    }
};

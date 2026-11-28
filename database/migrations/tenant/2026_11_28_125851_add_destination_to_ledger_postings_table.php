<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * The Business organisation a journal was frozen for (its URL, IAM resource and client), so a retry always goes
 * to the same ledger even if the tenant later points the integration somewhere else.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('ledger_postings', function (Blueprint $table): void {
            $table->jsonb('destination')->nullable()->after('payload');
        });
    }

    public function down(): void
    {
        Schema::table('ledger_postings', function (Blueprint $table): void {
            $table->dropColumn('destination');
        });
    }
};

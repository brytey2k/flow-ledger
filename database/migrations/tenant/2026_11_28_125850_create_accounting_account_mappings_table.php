<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * The Business ledger account each flow-ledger account role posts to: branch cash per branch, expense per cost
 * code, and the tenant-wide roles once each (no mappable). The code and name are kept for display only; the
 * account id is what journals carry.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('accounting_account_mappings', function (Blueprint $table): void {
            $table->id();
            $table->string('role', 30);
            $table->nullableMorphs('mappable');
            $table->unsignedBigInteger('business_account_id');
            $table->string('business_account_code', 100);
            $table->string('business_account_name');
            $table->timestamps();
        });

        DB::statement('CREATE UNIQUE INDEX accounting_account_mappings_one_per_role ON accounting_account_mappings (role, mappable_type, mappable_id) NULLS NOT DISTINCT');
        DB::statement("ALTER TABLE accounting_account_mappings ADD CONSTRAINT accounting_account_mappings_role_check CHECK (role IN ('branch_cash', 'expense', 'uncoded_expense', 'staff_advances', 'cash_clearing'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_account_mappings');
    }
};

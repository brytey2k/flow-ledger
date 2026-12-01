<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/* Two-step verification for workspace users who sign in with a password. */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', static function (Blueprint $table): void {
            // Encrypted with the app key (the `encrypted` cast); null until setup starts.
            $table->text('mfa_secret')->nullable();
            $table->timestamp('mfa_confirmed_at')->nullable();
            // The last 30-second step a code was accepted for: an older or equal one is refused, so a code works once.
            $table->unsignedBigInteger('mfa_last_used_step')->nullable();
        });

        Schema::create('user_mfa_recovery_codes', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('code_hash');
            $table->timestamp('used_at')->nullable();
            $table->timestamps();
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_mfa_recovery_codes');

        Schema::table('users', static function (Blueprint $table): void {
            $table->dropColumn(['mfa_secret', 'mfa_confirmed_at', 'mfa_last_used_step']);
        });
    }
};

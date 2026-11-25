<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('registration_users', function (Blueprint $table) {
    $table->id();

    $table->string('name', 150);
    $table->string('email', 190)->unique();
    $table->string('phone', 30)->nullable();
    $table->string('password');

    // Email Verification
    $table->string('email_verification_token_hash', 64)
        ->nullable()
        ->unique();

    $table->timestampTz('email_verification_expires_at')
        ->nullable()
        ->index();

    $table->timestampTz('email_verification_sent_at')
        ->nullable();

    $table->timestampTz('email_verified_at')
        ->nullable();

    // Registration Status
    $table->string('status', 40)
        ->default('pending_verification')
        ->index();

        $table->foreignId('updated_by')
        ->nullable()
        ->after('status')
        ->constrained('admin_users')
        ->nullOnDelete();

    $table->timestampsTz();
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('registration_users');
    }
};

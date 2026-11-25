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
    Schema::create('tenants', function (Blueprint $table) {

    $table->string('id')->primary();

    $table->string('code', 30)->unique();

    $table->foreignId('owner_registration_user_id')
        ->constrained('registration_users')
        ->restrictOnDelete();

    $table->string('business_name', 200)
        ->nullable();

    $table->string('database_name', 150)
        ->unique();

    $table->string('status', 40)
        ->default('provisioning')
        ->index();

    $table->timestampTz('provisioning_started_at')
        ->nullable();

    $table->timestampTz('provisioning_completed_at')
        ->nullable();

    $table->timestampTz('activated_at')
        ->nullable();

    $table->timestampTz('setup_completed_at')
        ->nullable();

    $table->jsonb('data')
        ->nullable();
    $table->foreignId('created_by_admin_id')
    ->nullable()
    ->constrained('admin_users')
    ->restrictOnDelete();
    
    $table->timestampsTz();

    $table->index(
        ['status', 'created_at'],
        'tenants_status_created_idx'
    );

    $table->index(
        ['owner_registration_user_id', 'status'],
        'tenants_owner_status_idx'
    );
});
}

    /**
     * Reverse the migrations.
     */
   public function down(): void
{
    Schema::dropIfExists('tenants');
}
};

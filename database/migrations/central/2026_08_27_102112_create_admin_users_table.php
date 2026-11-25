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
    Schema::create('admin_users', function (Blueprint $table) {
        $table->id();

        $table->string('name', 150);
        $table->string('email', 190)->unique();
        $table->string('password');

        $table->string('role_key', 50)->default('super_admin');
        $table->string('status', 30)->default('active')->index();

        $table->timestampTz('last_login_at')->nullable();

        $table->timestampsTz();
        $table->softDeletesTz();
         $table->timestampTz('password_changed_at')
    ->nullable()
    ->index();
    });
   
}
public function down(): void
{
    Schema::dropIfExists('admin_users');
}
};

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
        Schema::create('admin_user_permissions', function (Blueprint $table) {
    $table->id();

    $table->foreignId('admin_user_id')
        ->constrained('admin_users')
        ->cascadeOnDelete();

    $table->foreignId('admin_permission_id')
        ->constrained('admin_permissions')
        ->cascadeOnDelete();

    $table->unique([
        'admin_user_id',
        'admin_permission_id'
    ]);
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('admin_user_permissions');
    }
};

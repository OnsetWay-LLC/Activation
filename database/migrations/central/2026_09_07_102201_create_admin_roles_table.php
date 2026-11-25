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
      Schema::create('admin_roles', function (Blueprint $table) {
    $table->id();

    $table->string('name', 100);
    $table->string('key', 100)->unique();

    $table->text('description')->nullable();

    $table->boolean('is_system')->default(false);
    $table->boolean('is_active')->default(true);

    $table->timestampsTz();
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('admin_roles');
    }
};

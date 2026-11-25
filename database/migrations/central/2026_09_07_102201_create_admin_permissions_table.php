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
       Schema::create('admin_permissions', function (Blueprint $table) {
    $table->id();

    $table->string('name', 150);
    $table->string('key', 150)->unique();

    $table->string('module', 100)->index();

    $table->text('description')->nullable();

    $table->timestampsTz();
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('admin_permissions');
    }
};

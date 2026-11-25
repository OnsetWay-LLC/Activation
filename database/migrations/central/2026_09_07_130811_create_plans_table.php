<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $table) {
    $table->id();

    $table->string('name', 100)->unique();
    $table->string('description', 500)->nullable();

    $table->integer('user_limit');
    $table->integer('branch_limit');

    $table->decimal('price_per_user', 12, 2);
    $table->decimal('price_per_branch', 12, 2);

    $table->decimal('monthly_discount_percent', 5, 2)->default(0);
    $table->decimal('quarterly_discount_percent', 5, 2)->default(0);
    $table->decimal('yearly_discount_percent', 5, 2)->default(0);

    $table->decimal('max_additional_discount_percent', 5, 2)->default(0);

    $table->boolean('is_active')->default(true)->index();

    $table->foreignId('created_by')
        ->nullable()
        ->constrained('admin_users')
        ->restrictOnDelete();

    $table->foreignId('updated_by')
        ->nullable()
        ->constrained('admin_users')
        ->restrictOnDelete();

    $table->timestampsTz();

    $table->softDeletesTz();
    $table->index('deleted_at');
});
    }

    public function down(): void
    {
        Schema::dropIfExists('plans');
    }
};
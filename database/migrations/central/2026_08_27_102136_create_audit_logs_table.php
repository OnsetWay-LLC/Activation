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
    Schema::create('audit_logs', function (Blueprint $table) {
        $table->id();

        $table->foreignId('admin_user_id')
            ->nullable()
            ->constrained('admin_users')
            ->nullOnDelete();

        $table->string('action_key', 100)->index();

        $table->string('entity_type', 100)->nullable();
        $table->string('entity_id', 100)->nullable();

        $table->jsonb('old_values')->nullable();
        $table->jsonb('new_values')->nullable();

        $table->string('ip_address', 45)->nullable();
        $table->text('user_agent')->nullable();

        $table->timestampTz('created_at')->useCurrent();

        $table->index(
            ['entity_type', 'entity_id'],
            'audit_entity_idx'
        );
    });
}

    /**
     * Reverse the migrations.
     */
   public function down(): void
{
    Schema::dropIfExists('audit_logs');
}
};

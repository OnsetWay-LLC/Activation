<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admin_notifications', function (Blueprint $table) {
            $table->id();

            $table->foreignId('admin_user_id')
                ->constrained('admin_users')
                ->cascadeOnDelete();

            $table->string('type', 100);

            $table->string('title', 190);

            $table->text('message');

            $table->string('entity_type', 100)->nullable();

            $table->string('entity_id', 100)->nullable();

            $table->jsonb('data')->nullable();

            $table->timestampTz('read_at')->nullable();

            $table->timestampTz('created_at')->useCurrent();

            $table->index(
                ['admin_user_id', 'read_at', 'created_at'],
                'admin_notifications_user_read_created_idx'
            );

            $table->index(
                ['entity_type', 'entity_id'],
                'admin_notifications_entity_idx'
            );

            $table->index('type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_notifications');
    }
};
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {

            $table->foreignId('rejected_by')
                ->nullable()
                ->constrained('admin_users')
                ->nullOnDelete();

            $table->timestampTz('rejected_at')
                ->nullable();

            $table->text('rejection_reason')
                ->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {

            $table->dropForeign(['rejected_by']);

            $table->dropColumn([
                'rejected_by',
                'rejected_at',
                'rejection_reason',
            ]);
        });
    }
};
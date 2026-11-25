<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quotes', function (Blueprint $table) {
            $table->id();

            $table->foreignId('registration_user_id')
                ->constrained('registration_users')
                ->restrictOnDelete();

            $table->foreignId('plan_id')
                ->constrained('plans')
                ->restrictOnDelete();

            $table->unsignedInteger('requested_users');
            $table->unsignedInteger('requested_branches');

            $table->string('billing_period', 20);

            // Snapshot
            $table->decimal('price_per_user', 12, 2);
            $table->decimal('price_per_branch', 12, 2);

            // سعر حسابي مرجعي للمالية
            $table->decimal('base_price', 14, 2);

            // السعر الذي تعتمد عليه المالية
            $table->decimal('final_price', 14, 2)
                ->nullable();

            $table->string('status', 30)
                ->default('pending')
                ->index();

            $table->foreignId('approved_by')
                ->nullable()
                ->constrained('admin_users')
                ->nullOnDelete();

            $table->timestampTz('approved_at')
                ->nullable();

            $table->foreignId('rejected_by')
                ->nullable()
                ->constrained('admin_users')
                ->nullOnDelete();

            $table->timestampTz('rejected_at')
                ->nullable();

            $table->text('rejection_reason')
                ->nullable();

            $table->timestampTz('valid_until')
                ->nullable();

            $table->timestampTz('sent_at')
                ->nullable();

            $table->timestampsTz();

            $table->index([
                'registration_user_id',
                'status',
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quotes');
    }
};
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_activations', function (Blueprint $table) {

            $table->id();

            $table->foreignId('subscription_id')
                ->unique()
                ->constrained('subscriptions')
                ->cascadeOnDelete();

            // نخزن Hash فقط، وليس Token الحقيقي
            $table->string('token_hash', 64)
                ->unique();

            /*
             * pending
             * processing
             * completed
             * failed
             */
            $table->string('status', 30)
                ->default('pending')
                ->index();

            $table->timestampTz('expires_at')
                ->index();

            $table->timestampTz('used_at')
                ->nullable();

            $table->timestampTz('completed_at')
                ->nullable();

            $table->text('failure_reason')
                ->nullable();

            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_activations');
    }
};
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {

            $table->id();

            $table->string('invoice_number', 50)
                ->unique();

            $table->foreignId('registration_user_id')
                ->constrained('registration_users')
                ->restrictOnDelete();

            $table->foreignId('order_id')
                ->constrained('orders')
                ->restrictOnDelete();

            $table->foreignId('payment_id')
                ->unique()
                ->constrained('payments')
                ->restrictOnDelete();

            /*
            |--------------------------------------------------------------------------
            | Invoice Snapshot
            |--------------------------------------------------------------------------
            */

            $table->string('plan_name', 190);

            $table->string('billing_period', 30);

            $table->decimal('base_amount', 12, 2);

            $table->decimal(
                'billing_discount_amount',
                12,
                2
            )->default(0);

            $table->decimal(
                'additional_discount_amount',
                12,
                2
            )->default(0);

            $table->decimal('total_amount', 12, 2);

            /*
            | حاليًا Order عندك ما فيه Tax،
            | لذلك ما نخترع tax_amount.
            */

            $table->string('status', 30)
                ->default('paid')
                ->index();

            $table->timestampTz('issued_at');

            $table->timestampTz('paid_at');

            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
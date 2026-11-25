<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_receipts', function (Blueprint $table) {

            $table->id();

            $table->string('receipt_number', 50)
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

            $table->foreignId('invoice_id')
                ->constrained('invoices')
                ->restrictOnDelete();

            $table->decimal('amount', 12, 2);

            $table->string(
                'payment_method',
                50
            );

            $table->string(
                'transaction_reference',
                190
            )->nullable();

            $table->timestampTz('issued_at');

            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_receipts');
    }
};
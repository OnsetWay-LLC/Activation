<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {

            $table->id();


            /*
            |--------------------------------------------------------------------------
            | Order
            |--------------------------------------------------------------------------
            */

            $table->foreignId('order_id')
                ->constrained('orders')
                ->restrictOnDelete();


            /*
            |--------------------------------------------------------------------------
            | Payment Method
            |--------------------------------------------------------------------------
            |
            | visa
            | cash
            | bank_transfer
            | cliq
            |
            */

            $table->string('payment_method', 30)
                ->index();


            /*
            |--------------------------------------------------------------------------
            | Payment Status
            |--------------------------------------------------------------------------
            |
            | pending
            | paid
            | failed
            | cancelled
            | refunded
            |
            */

            $table->string('payment_status', 30)
                ->default('pending')
                ->index();


            /*
            |--------------------------------------------------------------------------
            | Amount
            |--------------------------------------------------------------------------
            |
            | Snapshot للمبلغ المطلوب دفعه وقت إنشاء Payment
            |
            */

            $table->decimal('amount', 12, 2);


            /*
            |--------------------------------------------------------------------------
            | References
            |--------------------------------------------------------------------------
            */

            // Reference يدخل من العميل أو البنك / CliQ
            $table->string(
                'transaction_reference',
                190
            )->nullable()->index();


            // Transaction ID من Payment Gateway
            $table->string(
                'gateway_transaction_id',
                190
            )->nullable()->unique();


            /*
            |--------------------------------------------------------------------------
            | Payment Proof
            |--------------------------------------------------------------------------
            |
            | مثال:
            | bank transfer receipt
            | CliQ screenshot
            |
            | نخزن path فقط، مش الملف نفسه داخل DB.
            |
            */

            $table->string(
                'payment_proof',
                500
            )->nullable();


            /*
            |--------------------------------------------------------------------------
            | Notes
            |--------------------------------------------------------------------------
            */

            $table->text('notes')
                ->nullable();


            /*
            |--------------------------------------------------------------------------
            | Paid At
            |--------------------------------------------------------------------------
            */

            $table->timestampTz('paid_at')
                ->nullable()
                ->index();


            /*
            |--------------------------------------------------------------------------
            | Manual Verification
            |--------------------------------------------------------------------------
            |
            | Cash / Bank Transfer / CliQ ممكن يحتاجوا Admin verification.
            |
            */

            $table->foreignId('verified_by')
                ->nullable()
                ->constrained('admin_users')
                ->nullOnDelete();

            $table->timestampTz('verified_at')
                ->nullable();


            /*
            |--------------------------------------------------------------------------
            | Timestamps
            |--------------------------------------------------------------------------
            */

            $table->timestampsTz();
        });
    }


    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
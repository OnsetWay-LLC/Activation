<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {

            $table->id();

            /*
            |--------------------------------------------------------------------------
            | Relations
            |--------------------------------------------------------------------------
            */

            $table->foreignId('registration_user_id')
                ->constrained('registration_users')
                ->restrictOnDelete();

            $table->foreignId('plan_id')
                ->constrained('plans')
                ->restrictOnDelete();


            /*
            |--------------------------------------------------------------------------
            | Plan Snapshot
            |--------------------------------------------------------------------------
            |
            | نحفظ القيم وقت إنشاء Order.
            | لو Admin عدل Plan لاحقاً، Order القديمة ما تتغير.
            |
            */

            $table->unsignedInteger('user_limit');

            $table->unsignedInteger('branch_limit');

            $table->decimal('price_per_user', 12, 2);

            $table->decimal('price_per_branch', 12, 2);


            /*
            |--------------------------------------------------------------------------
            | Billing
            |--------------------------------------------------------------------------
            */

            $table->string('billing_period', 20)
                ->index();

            // monthly / quarterly / yearly


            /*
            |--------------------------------------------------------------------------
            | Pricing Snapshot
            |--------------------------------------------------------------------------
            */

            // السعر قبل خصم Billing Period
            $table->decimal('base_price', 12, 2);

            // مثال: 10%
            $table->decimal(
                'billing_discount_percent',
                5,
                2
            )->default(0);

            // قيمة الخصم الفعلية
            $table->decimal(
                'billing_discount_amount',
                12,
                2
            )->default(0);

            // السعر بعد خصم monthly/quarterly/yearly
            $table->decimal(
                'price_after_billing_discount',
                12,
                2
            );


            /*
            |--------------------------------------------------------------------------
            | Additional Discount
            |--------------------------------------------------------------------------
            |
            | لاحقاً Admin ممكن يعطي خصم خاص.
            | percentage أو fixed.
            |
            */

            $table->string(
                'additional_discount_type',
                20
            )->nullable();

            $table->decimal(
                'additional_discount_value',
                12,
                2
            )->nullable();

            $table->decimal(
                'additional_discount_amount',
                12,
                2
            )->default(0);


            /*
            |--------------------------------------------------------------------------
            | Final Price
            |--------------------------------------------------------------------------
            */

            $table->decimal('final_price', 12, 2);


            /*
            |--------------------------------------------------------------------------
            | Status
            |--------------------------------------------------------------------------
            */

            $table->string('status', 40)
                ->default('pending_payment')
                ->index();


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
        Schema::dropIfExists('orders');
    }
};
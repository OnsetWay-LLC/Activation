<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscriptions', function (Blueprint $table) {

            $table->id();


            /*
            |--------------------------------------------------------------------------
            | Registration User
            |--------------------------------------------------------------------------
            */

            $table->foreignId('registration_user_id')
                ->constrained('registration_users')
                ->restrictOnDelete();


            /*
            |--------------------------------------------------------------------------
            | Initial Purchase
            |--------------------------------------------------------------------------
            |
            | هدول لأول Order / Payment أنشأوا الاشتراك.
            | Renewal لاحقاً يعدل نفس Subscription.
            |
            */

            $table->foreignId('order_id')
                ->unique()
                ->constrained('orders')
                ->restrictOnDelete();

            $table->foreignId('payment_id')
                ->unique()
                ->constrained('payments')
                ->restrictOnDelete();


            /*
            |--------------------------------------------------------------------------
            | Plan
            |--------------------------------------------------------------------------
            */

            $table->foreignId('plan_id')
                ->constrained('plans')
                ->restrictOnDelete();


            /*
            |--------------------------------------------------------------------------
            | Tenant
            |--------------------------------------------------------------------------
            |
            | قبل Activation ما في Tenant.
            | بعد نجاح Activation يتم تعبئته.
            |
            */

            $table->string('tenant_id')
                ->nullable()
                ->unique();

            $table->foreign('tenant_id')
                ->references('id')
                ->on('tenants')
                ->restrictOnDelete();


            /*
            |--------------------------------------------------------------------------
            | Subscription Snapshot
            |--------------------------------------------------------------------------
            |
            | ناخذهم من Order وليس من Plan الحالي.
            |
            */

            $table->string('billing_period', 20);

            $table->unsignedInteger('user_limit');

            $table->unsignedInteger('branch_limit');


            /*
            |--------------------------------------------------------------------------
            | Status
            |--------------------------------------------------------------------------
            |
            | pending_activation
            | active
            | suspended
            | expired
            | cancelled
            |
            */

            $table->string('status', 30)
                ->default('pending_activation')
                ->index();


            /*
            |--------------------------------------------------------------------------
            | Dates
            |--------------------------------------------------------------------------
            |
            | starts_at / expires_at يبقوا null قبل Activation.
            |
            */

            $table->timestampTz('starts_at')
                ->nullable();

            $table->timestampTz('expires_at')
                ->nullable()
                ->index();

            $table->timestampTz('last_renewed_at')
                ->nullable();


            /*
            |--------------------------------------------------------------------------
            | Admin Audit
            |--------------------------------------------------------------------------
            |
            | null = Subscription انعملت تلقائياً بعد Payment.
            |
            */

            $table->foreignId('created_by_admin_id')
                ->nullable()
                ->constrained('admin_users')
                ->restrictOnDelete();


            $table->timestampsTz();


            /*
            |--------------------------------------------------------------------------
            | Indexes
            |--------------------------------------------------------------------------
            */

            $table->index(
                ['registration_user_id', 'status'],
                'subscriptions_registration_status_idx'
            );

            $table->index(
                ['status', 'expires_at'],
                'subscriptions_status_expires_idx'
            );
        });
    }


    public function down(): void
    {
        Schema::dropIfExists('subscriptions');
    }
};
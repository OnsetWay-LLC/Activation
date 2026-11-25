<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
|--------------------------------------------------------------------------
| تجديد الاشتراك مع ترقية/تخفيض الخطة — 2026-11-11
|--------------------------------------------------------------------------
|
| orders: طلب تجديد لصالون قائم (order_type = renewal، tenant_id) — ما بيعمل
|   صالون جديد؛ بيمدّد نفس الاشتراك. change_type: same · upgrade · downgrade.
|   keep_selection (للتخفيض): اليوزرز/الفروع/المستودعات اللي بتضل فعّالة.
| subscriptions: الاشتراك واحد لكل صالون (tenant_id فريد). order_id = الطلب
|   اللي حدوده سارية. التخفيض بيستنّى آخر الفترة المدفوعة: pending_order_id
|   + pending_effective_at.
| subscription_logs: سجل كل تجديد/ترقية/تخفيض (الموديل كان موجود بلا جدول).
|
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('order_type', 20)->default('new')->after('plan_id');
            $table->string('tenant_id')->nullable()->after('order_type');
            $table->string('change_type', 20)->nullable()->after('tenant_id');
            $table->foreignId('previous_plan_id')->nullable()->after('change_type')->constrained('plans')->nullOnDelete();
            $table->json('keep_selection')->nullable()->after('previous_plan_id');
            $table->foreign('tenant_id')->references('id')->on('tenants')->nullOnDelete();
            $table->index(['tenant_id', 'status']);
        });

        Schema::table('subscriptions', function (Blueprint $table) {
            $table->foreignId('pending_order_id')->nullable()->after('order_id')->constrained('orders')->nullOnDelete();
            $table->timestamp('pending_effective_at')->nullable()->after('pending_order_id');
            $table->index('pending_effective_at');
        });

        Schema::create('subscription_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_id')->constrained('subscriptions')->cascadeOnDelete();
            $table->string('tenant_id')->nullable();
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->foreignId('payment_id')->nullable()->constrained('payments')->nullOnDelete();
            /* renewed · upgraded · downgrade_scheduled · downgraded */
            $table->string('action_type', 30);
            $table->foreignId('from_plan_id')->nullable()->constrained('plans')->nullOnDelete();
            $table->foreignId('to_plan_id')->nullable()->constrained('plans')->nullOnDelete();
            $table->json('previous_limits')->nullable();
            $table->json('new_limits')->nullable();
            $table->timestamp('previous_expires_at')->nullable();
            $table->timestamp('new_expires_at')->nullable();
            $table->timestamp('effective_at')->nullable();
            $table->unsignedSmallInteger('duration_value')->nullable();
            $table->string('duration_unit', 10)->nullable();
            $table->decimal('amount', 14, 3)->nullable();
            $table->string('currency', 3)->nullable();
            $table->string('payment_method', 30)->nullable();
            $table->string('reference_number', 120)->nullable();
            $table->foreignId('performed_by_admin_id')->nullable()->constrained('admin_users')->nullOnDelete();
            /* التخفيض: كم يوزر/فرع/مستودع انوقف. */
            $table->json('deactivated')->nullable();
            $table->string('notes', 1000)->nullable();
            $table->timestamps();
            $table->foreign('tenant_id')->references('id')->on('tenants')->nullOnDelete();
            $table->index(['tenant_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_logs');
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('pending_order_id');
            $table->dropColumn('pending_effective_at');
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign(['tenant_id']);
            $table->dropIndex(['tenant_id', 'status']);
            $table->dropConstrainedForeignId('previous_plan_id');
            $table->dropColumn(['order_type', 'tenant_id', 'change_type', 'keep_selection']);
        });
    }
};

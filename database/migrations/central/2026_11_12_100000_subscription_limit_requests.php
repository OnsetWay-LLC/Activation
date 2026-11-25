<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
|--------------------------------------------------------------------------
| طلبات تعديل حدود الاشتراك (زيادة/تخفيض يوزرز…) — 2026-11-12
|--------------------------------------------------------------------------
|
| subscription_limit_requests: الصالون (شاشة مستخدمي النظام) بيطلب +N أو −N
|   من مورد (users · branches · warehouses) ← لوحة صاحب المشروع بتسعّره
|   (أو ترفضه) ← الصالون بيقبل (ويدفع لو في سعر) أو بيرفض العرض ← بعد تحقق
|   الدفعة (نفس شاشة المدفوعات) الحد الجديد بيصير ساري بنفس الاشتراك:
|   pending → quoted → awaiting_payment → applied
|   (rejected · declined · cancelled · expired)
|   order_id = طلب «addon» (orders.order_type) بحدود الاشتراك الجديدة وسعر العرض.
|
| subscriptions.extra_*: فرق الحدود عن الخطة (موجب/سالب) — بيضل مع التجديد
|   وبيتسعّر فيه بسعر الوحدة بالخطة.
|
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_limit_requests', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id');
            $table->foreignId('subscription_id')->constrained('subscriptions')->cascadeOnDelete();
            $table->foreignId('registration_user_id')->nullable()->constrained('registration_users')->nullOnDelete();
            /* مين طلب من جوّا الصالون (auth.users بقاعدة الصالون — لقطة). */
            $table->unsignedBigInteger('requested_by_user_id')->nullable();
            $table->string('requested_by_name')->nullable();
            $table->string('requested_by_email')->nullable();
            /* users · branches · warehouses */
            $table->string('resource', 12);
            /* increase · decrease */
            $table->string('direction', 10);
            $table->unsignedSmallInteger('quantity');
            $table->unsignedInteger('current_limit');
            $table->unsignedInteger('requested_limit');
            $table->string('note', 1000)->nullable();
            /* التخفيض: مين بيضل فعّال (نفس keep_selection تبع التخفيض بالخطة). */
            $table->json('keep_selection')->nullable();
            $table->string('status', 20)->default('pending');
            $table->decimal('suggested_price', 14, 2)->nullable();
            $table->decimal('price', 14, 2)->nullable();
            $table->string('admin_note', 1000)->nullable();
            $table->timestamp('valid_until')->nullable();
            $table->foreignId('quoted_by')->nullable()->constrained('admin_users')->nullOnDelete();
            $table->timestamp('quoted_at')->nullable();
            $table->foreignId('rejected_by')->nullable()->constrained('admin_users')->nullOnDelete();
            $table->timestamp('rejected_at')->nullable();
            $table->string('rejection_reason', 1000)->nullable();
            $table->timestamp('responded_at')->nullable();
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->timestamp('applied_at')->nullable();
            $table->timestamps();

            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->index(['tenant_id', 'status']);
            $table->index(['status', 'id']);
        });

        Schema::table('subscriptions', function (Blueprint $table) {
            $table->integer('extra_users')->default(0)->after('warehouse_limit');
            $table->integer('extra_branches')->default(0)->after('extra_users');
            $table->integer('extra_warehouses')->default(0)->after('extra_branches');
        });
    }

    public function down(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropColumn(['extra_users', 'extra_branches', 'extra_warehouses']);
        });
        Schema::dropIfExists('subscription_limit_requests');
    }
};

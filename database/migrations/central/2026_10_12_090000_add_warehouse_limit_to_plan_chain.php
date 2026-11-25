<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
|--------------------------------------------------------------------------
| حدّ المستودعات في سلسلة الباقة
|--------------------------------------------------------------------------
|
| المستودعات بتمشي بنفس مسار الفروع بالضبط:
|
|   plans          التعريف — كم مستودع وبكم
|   orders         لقطة وقت الشراء (السعر بيتغيّر، الطلب لأ)
|   subscriptions  الحدّ الساري للاشتراك القائم
|
| والفرض بينقرأ من الـorder لا من الـplan — نفس ما بيعمل BranchService:
| لو الإدارة عدّلت الباقة بكرا، الاشتراك المدفوع ما بينقص ولا بيزيد.
|
| ==========================================================
| الافتراضيات صفر عن قصد
| ==========================================================
|
| price_per_warehouse بتدخل معادلة السعر (users + branches + warehouses).
| لو انضافت بقيمة غير صفر كانت أسعار **كل** الباقات القائمة تتغيّر في
| نفس اللحظة اللي بتمشي فيها الـmigration — وفواتير بتتبدّل بلا قرار
| من حدا. بالصفر، المعادلة بتضيف صفراً فالسعر ما بيتحرّك، والإدارة
| بتحطّ القيم الحقيقية من شاشة الباقات لما تقرّر.
|
| وحدّ صفر معناه: ما في مستودعات إضافية مسموحة بهاي الباقة — والمستودع
| الافتراضي اللي بينتنشأ مع الصالون خارج هذا الحدّ أصلاً.
|
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            $table->integer('warehouse_limit')
                ->default(0)
                ->after('branch_limit');

            $table->decimal('price_per_warehouse', 12, 2)
                ->default(0)
                ->after('price_per_branch');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedInteger('warehouse_limit')
                ->default(0)
                ->after('branch_limit');

            $table->decimal('price_per_warehouse', 12, 2)
                ->default(0)
                ->after('price_per_branch');
        });

        Schema::table('subscriptions', function (Blueprint $table) {
            $table->unsignedInteger('warehouse_limit')
                ->default(0)
                ->after('branch_limit');
        });
    }

    public function down(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            $table->dropColumn(['warehouse_limit', 'price_per_warehouse']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['warehouse_limit', 'price_per_warehouse']);
        });

        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropColumn('warehouse_limit');
        });
    }
};

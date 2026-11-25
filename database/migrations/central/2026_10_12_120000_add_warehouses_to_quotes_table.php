<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
|--------------------------------------------------------------------------
| المستودعات في طلب عرض السعر
|--------------------------------------------------------------------------
|
| عرض السعر كان بيسأل عن المستخدمين والفروع وحدهم، فالعميل اللي بده
| مستودعات ما كان إله طريقة يطلبها — والسعر المرجعي بيطلع ناقصاً،
| وفريق المبيعات بيكتشف الفرق بعد ما يرسل الرقم.
|
| price_per_warehouse **لقطة** مثل أختيها: سعر الباقة بيتغيّر، وعرض
| السعر المرسَل للعميل لأ. بدونها، فتح عرض قديم بعد تعديل التسعيرة
| بيعرض سعراً ما حدا وافق عليه.
|
| والافتراضيات صفر: عروض الأسعار القائمة ما بيتحرّك سعرها
| (صفر × أي سعر = صفر)، وهي أصلاً محسوبة ومخزَّنة في base_price.
|
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quotes', function (Blueprint $table) {
            $table->unsignedInteger('requested_warehouses')
                ->default(0)
                ->after('requested_branches');

            $table->decimal('price_per_warehouse', 12, 2)
                ->default(0)
                ->after('price_per_branch');
        });
    }

    public function down(): void
    {
        Schema::table('quotes', function (Blueprint $table) {
            $table->dropColumn(['requested_warehouses', 'price_per_warehouse']);
        });
    }
};

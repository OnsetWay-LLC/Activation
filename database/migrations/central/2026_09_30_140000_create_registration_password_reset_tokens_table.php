<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
|--------------------------------------------------------------------------
| Registration Password Reset Tokens
|--------------------------------------------------------------------------
|
| مرآة لـ admin_password_reset_tokens، بس لمستخدمي التسجيل
| (أصحاب الصالونات) بدل الأدمن.
|
| جدول منفصل مش عمود على registration_users: التوكن له عمر وحالة
| استخدام، وبنحتاج نلغي القديم عند طلب جديد. وأصلاً حارسان مختلفان
| وجدولا مستخدمين مختلفان — خلطهم بيخلّي توكن أدمن يشتغل على حساب
| عميل لو انزلق شرط في استعلام.
|
| بنخزّن hash التوكن مش التوكن: تسريب القاعدة ما بيعطي روابط صالحة.
|
*/

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('registration_password_reset_tokens', function (Blueprint $table) {
            $table->id();

            $table->foreignId('registration_user_id')
                ->constrained('registration_users')
                ->cascadeOnDelete();

            $table->string('token_hash', 64)->index();

            $table->timestampTz('expires_at');
            $table->timestampTz('used_at')->nullable();
            $table->timestampTz('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registration_password_reset_tokens');
    }
};

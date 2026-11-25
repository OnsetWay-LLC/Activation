<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
|--------------------------------------------------------------------------
| Payment Accounts
|--------------------------------------------------------------------------
|
| حساباتنا نحن — وين يحوّل العميل. مش حسابات العملاء.
|
| جدول واحد بعمود method بدل ثلاث جداول: الحقول متداخلة (اسم البنك
| واسم صاحب الحساب مشتركان بين الحوالة وكليك)، والعميل بيعرضهم
| بنفس الشكل، والأدمن بيديرهم من نفس الشاشة. ثلاث جداول كانت
| بتضاعف الكود بلا ما تضيف معنى.
|
| الأعمدة الخاصة بطريقة nullable — بيتحقق منها CreatePaymentAccountRequest
| حسب method (required_if)، مش على مستوى المخطط.
|
| مربوط بـ payments.payment_method نصياً فقط، بلا مفتاح أجنبي: الطرق
| ثابتة في كود التحقق (CreatePaymentRequest) مش في جدول، وإضافة جدول
| مرجعي لأجل ثلاث قيم بتعقّد بلا مقابل.
|
*/

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_accounts', function (Blueprint $table) {
            $table->id();

            /* bank_transfer | cliq | cash — نفس قيم payments.payment_method */
            $table->string('method', 30)->index();

            /*
            | تسمية داخلية تميّز الحسابات لما يكون في أكثر من واحد
            | لنفس الطريقة ("البنك العربي — الرئيسي"). بتظهر للعميل
            | كعنوان البطاقة.
            */
            $table->string('label', 120)->nullable();

            /* مشتركة: حوالة وكليك */
            $table->string('bank_name', 120)->nullable();
            $table->string('account_name', 150)->nullable();

            /* حوالة بنكية */
            $table->string('iban', 40)->nullable();
            $table->string('account_number', 60)->nullable();
            $table->string('swift', 20)->nullable();

            /* كليك — الاسم المستعار أو الرقم */
            $table->string('cliq_alias', 100)->nullable();

            /* نص حر: تعليمات إضافية، وهو كل المحتوى في حالة النقد */
            $table->text('instructions')->nullable();

            /*
            | المعطّل ما بيوصل للعميل أبداً. الحذف الناعم للأرشفة —
            | حساب قديم لازم يضل مقروءاً لما تراجع دفعة قديمة حُوّلت
            | إليه.
            */
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('admin_users')
                ->nullOnDelete();

            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('admin_users')
                ->nullOnDelete();

            $table->timestampsTz();
            $table->softDeletesTz();

            $table->index(['method', 'is_active', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_accounts');
    }
};

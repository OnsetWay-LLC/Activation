<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
|--------------------------------------------------------------------------
| المنتجات + ربطها بالخطط والعملاء والمستأجرين + صندوق الأحداث
|--------------------------------------------------------------------------
|
| خدمة التفعيل صارت مستقلة: كل خطة تابعة لمنتج، والعميل بيسجّل على منتج،
| والمستأجر بيتجهّز عند المنتج نفسه (webhook) بدل ما ننشئ قاعدته هون —
| فـ database_name صار اختياري (المنتج بيرجّعه إذا حب).
|
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->string('app_url', 500)->nullable();
            $table->string('provision_url', 500);
            $table->string('webhook_url', 500)->nullable();
            $table->text('webhook_secret');
            $table->string('tenant_code_prefix', 6)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();
            $table->softDeletesTz();
        });

        Schema::table('plans', function (Blueprint $table) {
            $table->foreignId('product_id')->nullable()->after('id')->constrained('products')->restrictOnDelete();
            $table->index(['product_id', 'is_active']);
        });

        Schema::table('registration_users', function (Blueprint $table) {
            $table->foreignId('product_id')->nullable()->after('id')->constrained('products')->restrictOnDelete();
        });

        Schema::table('tenants', function (Blueprint $table) {
            $table->foreignId('product_id')->nullable()->after('code')->constrained('products')->restrictOnDelete();
            $table->string('external_ref', 190)->nullable()->after('product_id');
            $table->string('database_name', 150)->nullable()->change();
            $table->index('product_id');
        });

        Schema::create('webhook_deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->string('tenant_id')->nullable();
            $table->foreign('tenant_id')->references('id')->on('tenants')->nullOnDelete();
            $table->string('event', 80);
            $table->jsonb('payload');
            $table->string('status', 20)->default('pending');
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->unsignedSmallInteger('last_status_code')->nullable();
            $table->text('last_error')->nullable();
            $table->timestampTz('next_attempt_at')->nullable();
            $table->timestampTz('delivered_at')->nullable();
            $table->timestampsTz();
            $table->index(['status', 'next_attempt_at']);
            $table->index(['tenant_id', 'event']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('webhook_deliveries');

        Schema::table('tenants', function (Blueprint $table) {
            $table->dropConstrainedForeignId('product_id');
            $table->dropColumn('external_ref');
        });

        Schema::table('registration_users', fn (Blueprint $table) => $table->dropConstrainedForeignId('product_id'));
        Schema::table('plans', fn (Blueprint $table) => $table->dropConstrainedForeignId('product_id'));
        Schema::dropIfExists('products');
    }
};

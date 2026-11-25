<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscription_activations', function (Blueprint $table) {

            // Raw token مشفر بواسطة Laravel
            $table->text('token_encrypted')
                ->nullable()
                ->after('token_hash');

            $table->timestampTz('generated_at')
                ->nullable()
                ->after('expires_at');

            $table->timestampTz('sent_at')
                ->nullable()
                ->after('generated_at');
        });
    }

    public function down(): void
    {
        Schema::table('subscription_activations', function (Blueprint $table) {
            $table->dropColumn([
                'token_encrypted',
                'generated_at',
                'sent_at',
            ]);
        });
    }
};
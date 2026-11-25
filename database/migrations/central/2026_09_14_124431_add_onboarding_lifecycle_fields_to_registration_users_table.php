<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('registration_users', function (Blueprint $table) {

            $table->timestampTz('onboarding_reminder_sent_at')
                ->nullable()
                ->index();

            $table->timestampTz('onboarding_expires_at')
                ->nullable()
                ->index();

            $table->softDeletesTz();
        });
    }

    public function down(): void
    {
        Schema::table('registration_users', function (Blueprint $table) {

            $table->dropColumn([
                'onboarding_reminder_sent_at',
                'onboarding_expires_at',
                'deleted_at',
            ]);
        });
    }
};
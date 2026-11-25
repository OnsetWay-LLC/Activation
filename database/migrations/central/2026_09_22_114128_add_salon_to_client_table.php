<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('registration_users', function (Blueprint $table) {

            $table->string('business_name', 190)
                ->nullable()
                ->index();

            $table->text('address')
                ->nullable();

        });
    }

    public function down(): void
    {
        Schema::table('registration_users', function (Blueprint $table) {

            $table->dropColumn([
                'business_name',
                'address',
            ]);

        });
    }
};
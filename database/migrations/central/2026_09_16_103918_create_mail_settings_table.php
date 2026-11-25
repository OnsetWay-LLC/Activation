<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mail_settings', function (Blueprint $table) {
            $table->id();

            $table->string('key', 50)->default('default')->unique();

            $table->string('mailer', 30)->default('smtp');

            $table->string('host', 255);
            $table->unsignedSmallInteger('port');

            // tls | ssl
            $table->string('encryption', 20);

            $table->string('username', 255);
            $table->text('password');

            $table->string('from_address', 255);
            $table->string('from_name', 255);

            $table->boolean('is_active')->default(true);

            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('admin_users')
                ->nullOnDelete();

            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mail_settings');
    }
};
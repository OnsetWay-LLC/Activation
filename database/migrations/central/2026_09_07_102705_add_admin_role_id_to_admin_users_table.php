<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admin_users', function (Blueprint $table) {
            $table->foreignId('admin_role_id')
                ->nullable()
                ->after('role_key')
                ->constrained('admin_roles')
                ->restrictOnDelete()
                ->index();
        });
    }

    public function down(): void
    {
        Schema::table('admin_users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('admin_role_id');
        });
    }
};
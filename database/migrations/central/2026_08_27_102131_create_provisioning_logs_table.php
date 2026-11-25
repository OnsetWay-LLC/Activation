<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
   public function up(): void
{
   Schema::create('provisioning_logs', function (Blueprint $table) {
    $table->id();

    $table->string('tenant_id');

    $table->string('step_key', 100);

    $table->string('status', 20)
        ->default('pending');

    $table->unsignedSmallInteger('attempt_number')
        ->default(1);

    $table->text('message')->nullable();

    $table->string('error_code', 100)->nullable();

    $table->text('error_details')->nullable();

    $table->timestampTz('started_at')->nullable();

    $table->timestampTz('completed_at')->nullable();

    $table->unsignedBigInteger('duration_ms')->nullable();

    $table->timestampsTz();

    $table->foreign('tenant_id')
        ->references('id')
        ->on('tenants')
        ->cascadeOnDelete();

    $table->index(
        ['tenant_id', 'step_key'],
        'provisioning_tenant_step_idx'
    );

    $table->index(
        ['tenant_id', 'status'],
        'provisioning_tenant_status_idx'
    );

    $table->index(
        ['step_key', 'status'],
        'provisioning_step_status_idx'
    );
});
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('provisioning_logs');
    }
};

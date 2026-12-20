<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_permit_audit_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('attendance_permit_request_id')->constrained('attendance_permit_requests')->restrictOnDelete();
            $table->string('action', 50);
            $table->foreignId('actor_user_id')->constrained('users')->restrictOnDelete();
            $table->jsonb('actor_role_snapshot');
            $table->string('status_before', 20)->nullable();
            $table->string('status_after', 20)->nullable();
            $table->text('reason')->nullable();
            $table->timestampTz('occurred_at');
            $table->index(['attendance_permit_request_id', 'occurred_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_permit_audit_events');
    }
};
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('attendance_correction_requests', function (Blueprint $table) {
            $table->id();
            $table->uuid('reference')->unique();
            $table->foreignId('attendance_record_id')->constrained('attendance_records')->restrictOnDelete();
            $table->foreignId('requester_user_id')->constrained('users')->restrictOnDelete();
            $table->string('correction_field', 32);
            $table->text('reason');
            $table->string('supporting_reference', 100)->nullable();
            $table->jsonb('requested_changes');
            $table->string('status', 20)->default('pending');
            $table->foreignId('reviewer_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->text('review_note')->nullable();
            $table->timestampTz('submitted_at');
            $table->timestampTz('reviewed_at')->nullable();
            $table->timestampTz('applied_at')->nullable();
            $table->timestampTz('base_record_updated_at');
            $table->timestampsTz();
            $table->index(['status', 'submitted_at']);
            $table->index(['attendance_record_id', 'status']);
        });

        DB::statement(
            'CREATE UNIQUE INDEX attendance_correction_requests_one_pending_field '.
            'ON attendance_correction_requests (attendance_record_id, correction_field) '.
            "WHERE status = 'pending'",
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('attendance_correction_requests');
    }
};

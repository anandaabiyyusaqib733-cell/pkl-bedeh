<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_records', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_placement_id')->constrained()->restrictOnDelete();
            $table->date('attendance_date');
            $table->timestampTz('checked_in_at')->nullable();
            $table->decimal('check_in_latitude', 10, 7)->nullable();
            $table->decimal('check_in_longitude', 10, 7)->nullable();
            $table->decimal('check_in_gps_accuracy', 8, 2)->nullable();
            $table->string('check_in_photo_path')->nullable();
            $table->string('check_in_location_status', 30)->nullable();
            $table->timestampTz('checked_out_at')->nullable();
            $table->decimal('check_out_latitude', 10, 7)->nullable();
            $table->decimal('check_out_longitude', 10, 7)->nullable();
            $table->decimal('check_out_gps_accuracy', 8, 2)->nullable();
            $table->string('check_out_photo_path')->nullable();
            $table->string('check_out_location_status', 30)->nullable();
            $table->string('status', 30)->default('checked_in');
            $table->text('validation_notes')->nullable();
            $table->timestampsTz();
            $table->unique(['student_profile_id', 'attendance_date']);
            $table->index(['student_placement_id', 'attendance_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_records');
    }
};

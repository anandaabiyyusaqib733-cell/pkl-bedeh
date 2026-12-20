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
        Schema::create('student_placements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_profile_id')->constrained('student_profiles')->cascadeOnDelete();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->foreignId('academic_year_id')->constrained()->restrictOnDelete();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('status', 20)->default('active');
            $table->string('industrial_supervisor_name')->nullable();
            $table->string('industrial_supervisor_position')->nullable();
            $table->string('industrial_supervisor_phone', 30)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE student_placements ADD CONSTRAINT student_placements_valid_period CHECK (ends_on >= starts_on)');
            DB::statement("CREATE UNIQUE INDEX student_placements_one_active_per_year ON student_placements (student_profile_id, academic_year_id) WHERE status = 'active'");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('DROP INDEX IF EXISTS student_placements_one_active_per_year');
            DB::statement('ALTER TABLE student_placements DROP CONSTRAINT IF EXISTS student_placements_valid_period');
        }
        Schema::dropIfExists('student_placements');
    }
};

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
        Schema::create('school_advisors', function (Blueprint $table) {
            $table->id();
            $table->string('full_name')->unique();
            $table->timestamps();
        });

        Schema::table('student_placements', function (Blueprint $table) {
            $table->foreignId('school_advisor_id')
                ->nullable()
                ->after('academic_year_id')
                ->constrained('school_advisors')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('student_placements', function (Blueprint $table) {
            $table->dropConstrainedForeignId('school_advisor_id');
        });

        Schema::dropIfExists('school_advisors');
    }
};

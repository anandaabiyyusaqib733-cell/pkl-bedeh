<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_journals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_profile_id')->constrained()->cascadeOnDelete();
            $table->date('activity_date');
            $table->string('title', 160);
            $table->text('description');
            $table->text('competencies')->nullable();
            $table->text('obstacles')->nullable();
            $table->string('photo_path')->nullable();
            $table->string('status', 30)->default('draft');
            $table->timestampTz('submitted_at')->nullable();
            $table->timestampsTz();
            $table->unique(['student_profile_id', 'activity_date']);
            $table->index(['student_profile_id', 'status', 'activity_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_journals');
    }
};

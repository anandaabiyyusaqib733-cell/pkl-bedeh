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
        Schema::table('student_feedback', function (Blueprint $table) {
            $table->string('status', 32)->default('new');
            $table->text('internal_note')->nullable();
            $table->foreignId('status_updated_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('status_updated_at')->nullable();
            $table->index(['status', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('student_feedback', function (Blueprint $table) {
            $table->dropIndex(['status', 'created_at']);
            $table->dropConstrainedForeignId('status_updated_by_user_id');
            $table->dropColumn(['status', 'internal_note', 'status_updated_at']);
        });
    }
};

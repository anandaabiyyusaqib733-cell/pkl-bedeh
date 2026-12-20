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
        Schema::table('school_classes', function (Blueprint $table) {
            $table->string('code', 30)->nullable();
            $table->foreignId('academic_year_id')->nullable()->constrained()->nullOnDelete();
        });
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('CREATE UNIQUE INDEX school_classes_academic_year_name_unique ON school_classes (academic_year_id, name)');
        } else {
            Schema::table('school_classes', function (Blueprint $table) {
                $table->unique(['academic_year_id', 'name']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('DROP INDEX IF EXISTS school_classes_academic_year_name_unique');
        }
        Schema::table('school_classes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('academic_year_id');
            $table->dropColumn(['code']);
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const INDEX = 'school_classes_code_generated_unique';

    public function up(): void
    {
        if (! Schema::hasTable('school_classes') || ! Schema::hasColumn('school_classes', 'code')) {
            return;
        }

        // Lewati bila sudah ada unique index pada kolom code.
        if (DB::getDriverName() === 'pgsql') {
            $indexes = DB::select("select indexdef from pg_indexes where schemaname = current_schema() and tablename = 'school_classes'");
            foreach ($indexes as $row) {
                if (preg_match('/CREATE UNIQUE INDEX .*\(code\)/i', $row->indexdef) === 1) {
                    return;
                }
            }
        }

        // Jangan memaksakan constraint bila data existing sudah bentrok.
        $duplicates = DB::table('school_classes')
            ->select('code')
            ->whereNotNull('code')
            ->where('code', '<>', '')
            ->groupBy('code')
            ->havingRaw('count(*) > 1')
            ->pluck('code');

        if ($duplicates->isNotEmpty()) {
            throw new RuntimeException('Kode kelas duplikat ditemukan: '.$duplicates->implode(', ').'. Rapikan data secara manual sebelum migrasi.');
        }

        DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS '.self::INDEX." ON school_classes (code) WHERE code IS NOT NULL AND code <> ''");
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS '.self::INDEX);
    }
};

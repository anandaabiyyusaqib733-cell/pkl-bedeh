<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::unprepared(
            'CREATE FUNCTION prevent_attendance_audit_mutation() RETURNS trigger '.
            'LANGUAGE plpgsql AS $$ '.
            "BEGIN RAISE EXCEPTION 'attendance audit events are append-only'; END; $$",
        );
        DB::unprepared(
            'CREATE TRIGGER prevent_attendance_audit_update '.
            'BEFORE UPDATE ON attendance_audit_events '.
            'FOR EACH ROW EXECUTE FUNCTION prevent_attendance_audit_mutation()',
        );
        DB::unprepared(
            'CREATE TRIGGER prevent_attendance_audit_delete '.
            'BEFORE DELETE ON attendance_audit_events '.
            'FOR EACH ROW EXECUTE FUNCTION prevent_attendance_audit_mutation()',
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::unprepared('DROP TRIGGER IF EXISTS prevent_attendance_audit_update ON attendance_audit_events');
        DB::unprepared('DROP TRIGGER IF EXISTS prevent_attendance_audit_delete ON attendance_audit_events');
        DB::unprepared('DROP FUNCTION IF EXISTS prevent_attendance_audit_mutation()');
    }
};

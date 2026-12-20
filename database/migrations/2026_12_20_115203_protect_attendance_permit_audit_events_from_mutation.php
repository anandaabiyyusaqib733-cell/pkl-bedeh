<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION prevent_attendance_permit_audit_event_mutation()
            RETURNS trigger AS $$
            BEGIN
                RAISE EXCEPTION 'Attendance permit audit events are append-only.';
            END;
            $$ LANGUAGE plpgsql
            SQL);

        DB::unprepared(<<<'SQL'
            CREATE TRIGGER attendance_permit_audit_events_are_immutable
            BEFORE UPDATE OR DELETE ON attendance_permit_audit_events
            FOR EACH ROW EXECUTE FUNCTION prevent_attendance_permit_audit_event_mutation()
            SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::unprepared('DROP TRIGGER IF EXISTS attendance_permit_audit_events_are_immutable ON attendance_permit_audit_events');
        DB::unprepared('DROP FUNCTION IF EXISTS prevent_attendance_permit_audit_event_mutation()');
    }
};

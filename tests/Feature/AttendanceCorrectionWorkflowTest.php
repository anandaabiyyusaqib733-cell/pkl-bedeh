<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Attendance\Models\AttendanceAuditEvent;
use App\Modules\Attendance\Models\AttendanceCorrectionRequest;
use App\Modules\Attendance\Models\AttendanceRecord;
use App\Modules\Attendance\Services\AttendanceCorrectionService;
use App\Modules\Companies\Models\Company;
use App\Modules\Placements\Models\StudentPlacement;
use App\Modules\Students\Models\AcademicYear;
use App\Modules\Students\Models\StudentProfile;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\MassAssignmentException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AttendanceCorrectionWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public static function reviewerRoles(): array
    {
        return [
            'admin' => ['admin'],
            'wali kelas' => ['wali_kelas'],
        ];
    }

    public function test_student_can_request_a_correction_for_their_own_attendance(): void
    {
        [$student, $record] = $this->attendanceForStudent();

        $this->actingAs($student)
            ->get(route('student.attendance.corrections.create', $record))
            ->assertOk()
            ->assertSee('Ajukan koreksi presensi');

        $response = $this->actingAs($student)->post(
            route('student.attendance.corrections.store', $record),
            $this->requestPayload(),
        );

        $response->assertRedirect(route('student.attendance.corrections.index'))
            ->assertSessionHas('status', 'Permintaan koreksi berhasil diajukan.');

        $correction = AttendanceCorrectionRequest::query()->firstOrFail();
        $this->actingAs($student)
            ->get(route('student.attendance.corrections.index'))
            ->assertOk()
            ->assertSee('Permintaan koreksi');
        $this->assertSame($student->getKey(), $correction->requester_user_id);
        $this->assertSame('pending', $correction->status);
        $this->assertSame('08:30:00', $correction->requested_changes['checked_in_at']
            ? CarbonImmutable::parse($correction->requested_changes['checked_in_at'])->timezone('Asia/Jakarta')->format('H:i:s')
            : null);
        $this->assertDatabaseHas('attendance_audit_events', [
            'correction_request_id' => $correction->getKey(),
            'action' => AttendanceAuditEvent::ACTION_REQUESTED,
            'actor_user_id' => $student->getKey(),
        ]);
    }

    public function test_student_cannot_request_a_correction_for_another_students_attendance(): void
    {
        [$student] = $this->attendanceForStudent('Siswa A');
        [, $otherRecord] = $this->attendanceForStudent('Siswa B');

        $this->actingAs($student)
            ->post(route('student.attendance.corrections.store', $otherRecord), $this->requestPayload())
            ->assertForbidden();

        $this->assertDatabaseCount('attendance_correction_requests', 0);
        $this->assertDatabaseCount('attendance_audit_events', 0);
    }

    #[DataProvider('reviewerRoles')]
    public function test_admin_and_wali_can_request_and_review_corrections_for_any_student(string $role): void
    {
        [$student, $record] = $this->attendanceForStudent();
        $reviewer = $this->userWithRole($role);
        $staffTarget = $this->attendanceForStudent('Siswa Target Staf', '2026-12-20')[1];

        $this->actingAs($reviewer)
            ->get(route('monitoring.attendance.corrections.create', $staffTarget))
            ->assertOk()
            ->assertSee('Ajukan koreksi presensi');
        $this->actingAs($reviewer)
            ->post(route('monitoring.attendance.corrections.store', $staffTarget), $this->requestPayload('2026-12-20'))
            ->assertRedirect();

        $staffCorrection = AttendanceCorrectionRequest::query()->firstOrFail();
        $this->assertSame($reviewer->getKey(), $staffCorrection->requester_user_id);

        $this->actingAs($student)
            ->post(route('student.attendance.corrections.store', $record), $this->requestPayload())
            ->assertRedirect();
        $studentCorrection = AttendanceCorrectionRequest::query()->where('requester_user_id', $student->getKey())->firstOrFail();

        $this->actingAs($reviewer)
            ->get(route('monitoring.attendance.corrections.index'))
            ->assertOk()
            ->assertSee('Permintaan koreksi');
        $this->actingAs($reviewer)
            ->get(route('monitoring.attendance.corrections.show', $studentCorrection))
            ->assertOk()
            ->assertSee('Nilai yang diusulkan')
            ->assertSee('Setujui dan terapkan');
        $this->actingAs($reviewer)
            ->post(route('monitoring.attendance.corrections.approve', $studentCorrection), ['review_note' => 'Disetujui'])
            ->assertRedirect(route('monitoring.attendance.corrections.show', $studentCorrection));

        [$secondStudent, $secondRecord] = $this->attendanceForStudent('Siswa Ketiga', '2026-12-21');
        $this->actingAs($secondStudent)
            ->post(route('student.attendance.corrections.store', $secondRecord), $this->requestPayload('2026-12-21'))
            ->assertRedirect();
        $rejection = AttendanceCorrectionRequest::query()
            ->where('attendance_record_id', $secondRecord->getKey())
            ->firstOrFail();

        $this->actingAs($reviewer)
            ->post(route('monitoring.attendance.corrections.reject', $rejection), ['review_note' => 'Bukti belum memadai'])
            ->assertRedirect(route('monitoring.attendance.corrections.show', $rejection));

        $this->assertDatabaseHas('attendance_correction_requests', [
            'id' => $studentCorrection->getKey(),
            'status' => AttendanceCorrectionRequest::STATUS_APPROVED,
            'reviewer_user_id' => $reviewer->getKey(),
        ]);
        $this->assertDatabaseHas('attendance_correction_requests', [
            'id' => $rejection->getKey(),
            'status' => AttendanceCorrectionRequest::STATUS_REJECTED,
            'review_note' => 'Bukti belum memadai',
        ]);
    }

    public function test_student_cannot_approve_or_reject_a_correction_request(): void
    {
        [$student, $record] = $this->attendanceForStudent();
        $correction = $this->submitCorrection($student, $record);

        $this->actingAs($student)
            ->post(route('monitoring.attendance.corrections.approve', $correction), [])
            ->assertForbidden();
        $this->actingAs($student)
            ->post(route('monitoring.attendance.corrections.reject', $correction), ['review_note' => 'Ditolak'])
            ->assertForbidden();

        $this->assertDatabaseHas('attendance_correction_requests', [
            'id' => $correction->getKey(),
            'status' => AttendanceCorrectionRequest::STATUS_PENDING,
            'reviewer_user_id' => null,
        ]);
    }

    #[DataProvider('reviewerRoles')]
    public function test_requester_cannot_approve_or_reject_their_own_request(string $role): void
    {
        $requester = $this->userWithRole($role);
        [, $record] = $this->attendanceForStudent();
        $correction = $this->submitCorrection($requester, $record);

        $this->actingAs($requester)
            ->post(route('monitoring.attendance.corrections.approve', $correction), [])
            ->assertForbidden();
        $this->actingAs($requester)
            ->post(route('monitoring.attendance.corrections.reject', $correction), ['review_note' => 'Tutup sendiri'])
            ->assertForbidden();

        $this->assertDatabaseHas('attendance_correction_requests', [
            'id' => $correction->getKey(),
            'status' => AttendanceCorrectionRequest::STATUS_PENDING,
        ]);
    }

    public function test_unallowlisted_field_and_extra_attributes_are_rejected(): void
    {
        [$student, $record] = $this->attendanceForStudent();

        $this->actingAs($student)
            ->post(route('student.attendance.corrections.store', $record), [
                ...$this->requestPayload(),
                'field' => 'check_in_latitude',
            ])
            ->assertSessionHasErrors('field');

        $this->actingAs($student)
            ->post(route('student.attendance.corrections.store', $record), [
                ...$this->requestPayload(),
                'check_in_latitude' => -6.2,
            ])
            ->assertSessionHasErrors('field');

        $this->assertDatabaseCount('attendance_correction_requests', 0);
    }

    public function test_request_reason_is_required(): void
    {
        [$student, $record] = $this->attendanceForStudent();
        $payload = $this->requestPayload();
        unset($payload['reason']);

        $this->actingAs($student)
            ->post(route('student.attendance.corrections.store', $record), $payload)
            ->assertSessionHasErrors('reason');

        $this->assertDatabaseCount('attendance_correction_requests', 0);
    }

    public function test_rejection_requires_a_reason_and_records_the_decision(): void
    {
        [$student, $record] = $this->attendanceForStudent();
        $correction = $this->submitCorrection($student, $record);
        $reviewer = $this->userWithRole('wali_kelas');

        $this->actingAs($reviewer)
            ->post(route('monitoring.attendance.corrections.reject', $correction), [])
            ->assertSessionHasErrors('review_note');

        $this->actingAs($reviewer)
            ->post(route('monitoring.attendance.corrections.reject', $correction), ['review_note' => 'Alasan penolakan'])
            ->assertRedirect(route('monitoring.attendance.corrections.show', $correction));

        $this->assertDatabaseHas('attendance_correction_requests', [
            'id' => $correction->getKey(),
            'status' => AttendanceCorrectionRequest::STATUS_REJECTED,
            'review_note' => 'Alasan penolakan',
        ]);
        $this->assertDatabaseHas('attendance_audit_events', [
            'correction_request_id' => $correction->getKey(),
            'action' => AttendanceAuditEvent::ACTION_REJECTED,
            'actor_user_id' => $reviewer->getKey(),
        ]);
    }

    public function test_duplicate_pending_request_for_the_same_field_is_rejected(): void
    {
        [$student, $record] = $this->attendanceForStudent();
        $this->submitCorrection($student, $record);

        $this->actingAs($student)
            ->post(route('student.attendance.corrections.store', $record), $this->requestPayload())
            ->assertSessionHasErrors('field');

        $this->assertDatabaseCount('attendance_correction_requests', 1);
        $this->assertDatabaseCount('attendance_audit_events', 1);
    }

    public function test_stale_request_is_marked_and_not_applied(): void
    {
        [$student, $record] = $this->attendanceForStudent();
        $correction = $this->submitCorrection($student, $record);
        $record->forceFill([
            'validation_notes' => 'Record diperbarui di luar workflow koreksi.',
            'updated_at' => $record->updated_at->addMinute(),
        ])->save();
        $originalCheckIn = $record->fresh()->checked_in_at->toIso8601String();
        $reviewer = $this->userWithRole('admin');

        $this->actingAs($reviewer)
            ->post(route('monitoring.attendance.corrections.approve', $correction), [])
            ->assertRedirect(route('monitoring.attendance.corrections.show', $correction))
            ->assertSessionHas('status', 'Permintaan kedaluwarsa karena data presensi berubah. Ajukan koreksi baru.');

        $this->assertDatabaseHas('attendance_correction_requests', [
            'id' => $correction->getKey(),
            'status' => AttendanceCorrectionRequest::STATUS_STALE,
            'reviewer_user_id' => $reviewer->getKey(),
        ]);
        $this->assertSame($originalCheckIn, $record->fresh()->checked_in_at->toIso8601String());
        $this->assertDatabaseHas('attendance_audit_events', [
            'correction_request_id' => $correction->getKey(),
            'action' => AttendanceAuditEvent::ACTION_STALE,
        ]);
    }

    public function test_approval_is_single_use_and_audit_events_have_no_mutation_endpoint(): void
    {
        [$student, $record] = $this->attendanceForStudent();
        $correction = $this->submitCorrection($student, $record);
        $reviewer = $this->userWithRole('admin');

        $this->actingAs($reviewer)
            ->post(route('monitoring.attendance.corrections.approve', $correction), [])
            ->assertRedirect();
        $this->actingAs($reviewer)
            ->post(route('monitoring.attendance.corrections.approve', $correction), [])
            ->assertForbidden();

        $event = AttendanceAuditEvent::query()->where('correction_request_id', $correction->getKey())->firstOrFail();
        $this->actingAs($reviewer)
            ->get(route('monitoring.attendance.audit', $record))
            ->assertOk()
            ->assertSee('Riwayat presensi')
            ->assertSee('Permintaan diajukan');
        $this->actingAs($reviewer)
            ->put('/monitoring/attendance/audit-events/'.$event->getKey(), ['reason' => 'tamper'])
            ->assertNotFound();
        $this->actingAs($reviewer)
            ->delete('/monitoring/attendance/audit-events/'.$event->getKey())
            ->assertNotFound();

        $this->assertDatabaseHas('attendance_correction_requests', [
            'id' => $correction->getKey(),
            'status' => AttendanceCorrectionRequest::STATUS_APPROVED,
        ]);
        $this->assertDatabaseCount('attendance_audit_events', 3);
        $this->assertDatabaseHas('attendance_audit_events', [
            'correction_request_id' => $correction->getKey(),
            'action' => AttendanceAuditEvent::ACTION_APPLIED,
        ]);
        $this->assertSame(
            '2026-12-19 08:30:00',
            $record->fresh()->checked_in_at->timezone('Asia/Jakarta')->format('Y-m-d H:i:s'),
        );
    }

    public function test_audit_model_rejects_mass_assignment_update_and_delete(): void
    {
        [$student, $record] = $this->attendanceForStudent();
        $correction = $this->submitCorrection($student, $record);
        $event = AttendanceAuditEvent::query()
            ->where('correction_request_id', $correction->getKey())
            ->firstOrFail();

        try {
            $event->fill(['reason' => 'input tidak boleh mengubah audit']);
        } catch (MassAssignmentException) {
        }
        $this->assertSame('Keterangan koreksi untuk pengujian.', $event->reason);

        try {
            $event->forceFill(['reason' => 'direct tamper']);
            $event->save();
            $this->fail('Audit event update should be rejected.');
        } catch (LogicException) {
        }

        try {
            $event->delete();
            $this->fail('Audit event delete should be rejected.');
        } catch (LogicException) {
        }
    }

    public function test_request_model_rejects_invalid_initial_status_and_state_reopening(): void
    {
        [$student, $record] = $this->attendanceForStudent();
        $correction = $this->submitCorrection($student, $record);
        $reviewer = $this->userWithRole('admin');

        try {
            $correction->forceFill(['status' => 'cancelled'])->save();
            $this->fail('Unknown correction statuses must be rejected.');
        } catch (LogicException) {
        }

        $this->assertDatabaseHas('attendance_correction_requests', [
            'id' => $correction->getKey(),
            'status' => AttendanceCorrectionRequest::STATUS_PENDING,
        ]);

        $this->actingAs($reviewer)
            ->post(route('monitoring.attendance.corrections.reject', $correction), ['review_note' => 'Ditolak'])
            ->assertRedirect();

        try {
            $correction->fresh()->forceFill(['status' => AttendanceCorrectionRequest::STATUS_PENDING])->save();
            $this->fail('Rejected requests must not be reopened.');
        } catch (LogicException) {
        }
    }

    public function test_reject_service_requires_reason_and_does_not_process_manipulated_status(): void
    {
        [$student, $record] = $this->attendanceForStudent();
        $correction = $this->submitCorrection($student, $record);
        $reviewer = $this->userWithRole('admin');

        try {
            app(AttendanceCorrectionService::class)
                ->reject($reviewer, $correction, '   ');
            $this->fail('Empty rejection reasons must be rejected.');
        } catch (ValidationException) {
        }

        $this->assertDatabaseHas('attendance_correction_requests', [
            'id' => $correction->getKey(),
            'status' => AttendanceCorrectionRequest::STATUS_PENDING,
        ]);
    }

    public function test_audit_failure_rolls_back_record_and_approval_changes(): void
    {
        [$student, $record] = $this->attendanceForStudent();
        $correction = $this->submitCorrection($student, $record);
        $reviewer = $this->userWithRole('admin');
        $originalCheckIn = $record->checked_in_at->toIso8601String();
        config(['app.debug' => false]);
        Exceptions::fake();
        DB::unprepared(
            'CREATE TRIGGER fail_correction_applied_audit '.
            'BEFORE INSERT ON attendance_audit_events '.
            "WHEN NEW.action = 'correction_applied' ".
            "BEGIN SELECT RAISE(ABORT, 'audit insert failure'); END",
        );

        try {
            $this->actingAs($reviewer)
                ->post(route('monitoring.attendance.corrections.approve', $correction), [])
                ->assertServerError()
                ->assertDontSee('audit insert failure');
        } finally {
            DB::unprepared('DROP TRIGGER IF EXISTS fail_correction_applied_audit');
        }

        Exceptions::assertReported(QueryException::class);
        $this->assertSame($originalCheckIn, $record->fresh()->checked_in_at->toIso8601String());
        $this->assertDatabaseHas('attendance_correction_requests', [
            'id' => $correction->getKey(),
            'status' => AttendanceCorrectionRequest::STATUS_PENDING,
            'reviewer_user_id' => null,
        ]);
        $this->assertDatabaseCount('attendance_audit_events', 1);
    }

    public function test_student_cannot_view_another_students_correction_audit(): void
    {
        [$student] = $this->attendanceForStudent('Siswa A');
        [$otherStudent, $otherRecord] = $this->attendanceForStudent('Siswa B');
        $correction = $this->submitCorrection($otherStudent, $otherRecord);

        $this->actingAs($student)
            ->get(route('student.attendance.corrections.show', $correction))
            ->assertForbidden();
        $this->actingAs($student)
            ->get(route('student.attendance.audit', $otherRecord))
            ->assertForbidden();
    }

    public function test_student_can_view_only_their_own_attendance_audit(): void
    {
        [$student, $record] = $this->attendanceForStudent('Siswa Audit');
        $correction = $this->submitCorrection($student, $record);

        $this->actingAs($student)
            ->get(route('student.attendance.audit', $record))
            ->assertOk()
            ->assertSee('Riwayat presensi')
            ->assertSee('Permintaan diajukan');

        $this->assertDatabaseHas('attendance_correction_requests', [
            'id' => $correction->getKey(),
            'status' => AttendanceCorrectionRequest::STATUS_PENDING,
        ]);
    }

    public function test_correction_does_not_change_or_expose_private_photo(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        Storage::disk('local')->put('attendance/private-photo.jpg', 'private image');
        [$student, $record] = $this->attendanceForStudent();
        $record->update(['check_in_photo_path' => 'attendance/private-photo.jpg']);
        $correction = $this->submitCorrection($student, $record);
        $reviewer = $this->userWithRole('wali_kelas');

        $this->actingAs($reviewer)
            ->post(route('monitoring.attendance.corrections.approve', $correction), [])
            ->assertRedirect();

        $this->assertSame('attendance/private-photo.jpg', $record->fresh()->check_in_photo_path);
        Storage::disk('local')->assertExists('attendance/private-photo.jpg');
        $this->assertFalse(Storage::disk('public')->exists('attendance/private-photo.jpg'));
        $this->actingAs($student)
            ->get(route('student.attendance.corrections.show', $correction))
            ->assertOk()
            ->assertDontSee('attendance/private-photo.jpg')
            ->assertDontSee('/storage/');
    }

    public function test_timestamp_must_preserve_attendance_date_and_check_in_order(): void
    {
        [$student, $record] = $this->attendanceForStudent('Siswa Lengkap', '2026-12-19', complete: true);

        $this->actingAs($student)
            ->post(route('student.attendance.corrections.store', $record), [
                'field' => 'checked_in_at',
                'value' => '2026-12-19T15:00:00',
                'reason' => 'Waktu check-in salah',
            ])
            ->assertSessionHasErrors('value');
        $this->actingAs($student)
            ->post(route('student.attendance.corrections.store', $record), [
                'field' => 'checked_out_at',
                'value' => '2026-12-19T07:59:00',
                'reason' => 'Waktu check-out salah',
            ])
            ->assertSessionHasErrors('value');
        $this->actingAs($student)
            ->post(route('student.attendance.corrections.store', $record), [
                'field' => 'checked_out_at',
                'value' => '2026-12-20T16:00:00',
                'reason' => 'Tanggal di luar presensi',
            ])
            ->assertSessionHasErrors('value');

        $this->assertDatabaseCount('attendance_correction_requests', 0);
    }

    public function test_status_is_derived_from_timestamps_when_correction_is_applied(): void
    {
        [$student, $record] = $this->attendanceForStudent();
        $record->update(['status' => 'legacy_status']);
        $correction = $this->submitCorrection($student, $record);
        $reviewer = $this->userWithRole('admin');

        $this->actingAs($reviewer)
            ->post(route('monitoring.attendance.corrections.approve', $correction), [])
            ->assertRedirect();

        $this->assertSame('checked_in', $record->fresh()->status);
    }

    public function test_policy_enforces_ownership_active_roles_and_separation_of_duties(): void
    {
        [$student, $record] = $this->attendanceForStudent('Siswa A');
        [$otherStudent, $otherRecord] = $this->attendanceForStudent('Siswa B');
        $admin = $this->userWithRole('admin');
        $wali = $this->userWithRole('wali_kelas');
        $inactiveReviewer = $this->userWithRole('admin', active: false);
        $correction = $this->submitCorrection($student, $record);

        $this->assertTrue(Gate::forUser($student)->allows('create', [AttendanceCorrectionRequest::class, $record]));
        $this->assertFalse(Gate::forUser($student)->allows('create', [AttendanceCorrectionRequest::class, $otherRecord]));
        $this->assertTrue(Gate::forUser($admin)->allows('create', [AttendanceCorrectionRequest::class, $otherRecord]));
        $this->assertTrue(Gate::forUser($wali)->allows('create', [AttendanceCorrectionRequest::class, $otherRecord]));
        $this->assertTrue(Gate::forUser($student)->allows('view', $correction));
        $this->assertFalse(Gate::forUser($otherStudent)->allows('view', $correction));
        $this->assertFalse(Gate::forUser($student)->allows('review', $correction));
        $this->assertTrue(Gate::forUser($admin)->allows('review', $correction));
        $this->assertTrue(Gate::forUser($wali)->allows('review', $correction));
        $this->assertFalse(Gate::forUser($inactiveReviewer)->allows('review', $correction));
    }

    private function attendanceForStudent(
        string $name = 'Siswa Uji',
        string $date = '2026-12-19',
        bool $complete = false,
    ): array {
        $student = $this->userWithRole('siswa', name: $name);
        $profile = StudentProfile::query()->create([
            'user_id' => $student->getKey(),
            'nis' => fake()->unique()->numerify('########'),
            'full_name' => $name,
        ]);
        $company = Company::query()->create([
            'code' => fake()->unique()->bothify('CMP-###'),
            'name' => 'Perusahaan Uji',
        ]);
        $academicYear = AcademicYear::query()->create([
            'name' => fake()->unique()->bothify('2026/2027-###'),
            'starts_on' => '2026-07-01',
            'ends_on' => '2027-06-30',
            'is_active' => true,
        ]);
        $placement = StudentPlacement::query()->create([
            'student_profile_id' => $profile->getKey(),
            'company_id' => $company->getKey(),
            'academic_year_id' => $academicYear->getKey(),
            'starts_on' => '2026-01-01',
            'ends_on' => '2027-12-31',
            'status' => 'active',
        ]);
        $record = AttendanceRecord::query()->create([
            'student_profile_id' => $profile->getKey(),
            'student_placement_id' => $placement->getKey(),
            'attendance_date' => $date,
            'checked_in_at' => $date.' 08:00:00',
            'checked_out_at' => $complete ? $date.' 15:00:00' : null,
            'status' => $complete ? 'completed' : 'checked_in',
            'check_in_location_status' => 'pending',
        ]);

        return [$student, $record];
    }

    private function userWithRole(string $role, bool $active = true, ?string $name = null): User
    {
        $user = User::factory()->create([
            'name' => $name ?? ucfirst(str_replace('_', ' ', $role)).' Uji',
            'role' => $role,
            'is_active' => $active,
        ]);
        $user->assignRole($role);

        return $user;
    }

    private function submitCorrection(
        User $requester,
        AttendanceRecord $record,
        string $field = 'checked_in_at',
        string $value = '2026-12-19T08:30:00',
    ): AttendanceCorrectionRequest {
        $route = $requester->hasAnyRole('admin', 'wali_kelas')
            ? 'monitoring.attendance.corrections.store'
            : 'student.attendance.corrections.store';

        $this->actingAs($requester)
            ->post(route($route, $record), [
                'field' => $field,
                'value' => $value,
                'reason' => 'Keterangan koreksi untuk pengujian.',
            ])
            ->assertRedirect();

        return AttendanceCorrectionRequest::query()
            ->where('attendance_record_id', $record->getKey())
            ->latest('id')
            ->firstOrFail();
    }

    private function requestPayload(string $date = '2026-12-19'): array
    {
        return [
            'field' => 'checked_in_at',
            'value' => $date.'T08:30:00',
            'reason' => 'Keterangan koreksi untuk pengujian.',
        ];
    }
}

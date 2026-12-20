<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Attendance\Models\AttendancePermitAuditEvent;
use App\Modules\Attendance\Models\AttendancePermitRequest;
use App\Modules\Attendance\Models\AttendanceRecord;
use App\Modules\Attendance\Services\AttendancePermitService;
use App\Modules\Companies\Models\Company;
use App\Modules\Placements\Models\StudentPlacement;
use App\Modules\Students\Models\AcademicYear;
use App\Modules\Students\Models\StudentProfile;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AttendancePermitWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private int $studentSequence = 0;

    public static function permitTypes(): array
    {
        return [
            'izin' => [AttendancePermitRequest::TYPE_IZIN],
            'sakit' => [AttendancePermitRequest::TYPE_SAKIT],
        ];
    }

    public static function invalidStartDates(): array
    {
        return [
            'tanggal lampau' => ['2026-12-19'],
            'tanggal mendatang' => ['2026-12-21'],
        ];
    }

    public static function blockingStatuses(): array
    {
        return [
            'menunggu' => [AttendancePermitRequest::STATUS_PENDING],
            'disetujui' => [AttendancePermitRequest::STATUS_APPROVED],
        ];
    }

    public static function reviewerRoles(): array
    {
        return [
            'admin' => ['admin'],
            'wali kelas' => ['wali_kelas'],
        ];
    }

    #[DataProvider('permitTypes')]
    public function test_student_can_submit_either_permit_type_without_evidence(string $type): void
    {
        $this->freezeAtToday();
        [$student] = $this->student();

        $this->actingAs($student)
            ->post(route('student.attendance.permits.store'), $this->payload($type))
            ->assertRedirect(route('student.attendance.index'))
            ->assertSessionHas('status', 'Pengajuan izin atau sakit berhasil dikirim.');

        $permit = AttendancePermitRequest::query()->firstOrFail();
        $this->assertSame($type, $permit->type);
        $this->assertSame(AttendancePermitRequest::STATUS_PENDING, $permit->status);
        $this->assertNull($permit->evidence_path);
        $this->assertDatabaseHas('attendance_permit_audit_events', [
            'attendance_permit_request_id' => $permit->getKey(),
            'action' => AttendancePermitAuditEvent::ACTION_CREATED,
            'actor_user_id' => $student->getKey(),
            'status_before' => null,
            'status_after' => AttendancePermitRequest::STATUS_PENDING,
        ]);

        $this->actingAs($student)
            ->get(route('student.attendance.index'))
            ->assertOk()
            ->assertSee('Check-in tidak tersedia')
            ->assertDontSee('Ajukan izin atau sakit');
    }

    public function test_student_can_submit_multi_day_request_with_private_optional_evidence(): void
    {
        $this->freezeAtToday();
        Storage::fake('local');
        Storage::fake('public');
        [$student, $profile] = $this->student();

        $this->actingAs($student)
            ->post(route('student.attendance.permits.store'), [
                ...$this->payload(AttendancePermitRequest::TYPE_SAKIT, '2026-12-22'),
                'evidence' => UploadedFile::fake()->create('surat-dokter.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect(route('student.attendance.index'));

        $permit = AttendancePermitRequest::query()->firstOrFail();
        $this->assertSame($profile->getKey(), $permit->student_profile_id);
        $this->assertSame('2026-12-20', $permit->start_date->toDateString());
        $this->assertSame('2026-12-22', $permit->end_date->toDateString());
        $this->assertStringStartsWith('attendance/permits/', $permit->evidence_path);
        Storage::disk('local')->assertExists($permit->evidence_path);
        Storage::disk('public')->assertMissing($permit->evidence_path);

        $this->actingAs($student)
            ->get(route('student.attendance.index'))
            ->assertOk()
            ->assertSee('Riwayat pengajuan')
            ->assertSee('20-12-2026')
            ->assertSee('22-12-2026')
            ->assertSee('Unduh bukti');
    }

    public function test_student_cannot_read_or_download_another_students_permit_evidence(): void
    {
        $this->freezeAtToday();
        Storage::fake('local');
        [$owner] = $this->student('Pemilik');
        [$otherStudent] = $this->student('Siswa lain');
        $path = UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf')->store('attendance/permits', 'local');
        $permit = app(AttendancePermitService::class)->submit($owner, [
            ...$this->payload(),
            'evidence_path' => $path,
        ]);

        $this->actingAs($otherStudent)
            ->get(route('student.attendance.index'))
            ->assertOk()
            ->assertDontSee('Alasan pengajuan sintetis.');

        $this->actingAs($otherStudent)
            ->get(route('student.attendance.permits.evidence', $permit))
            ->assertForbidden();

        $this->actingAs($owner)
            ->get(route('student.attendance.permits.evidence', $permit))
            ->assertOk()
            ->assertHeader('content-disposition');
    }

    public function test_student_and_review_monitoring_escape_untrusted_permit_reasons(): void
    {
        $this->freezeAtToday();
        [$student, $profile] = $this->student();
        $this->placementFor($profile);
        $payload = $this->payload();
        $payload['reason'] = '<script>alert("xss")</script>';

        $this->actingAs($student)
            ->post(route('student.attendance.permits.store'), $payload)
            ->assertRedirect();

        $this->actingAs($student)
            ->get(route('student.attendance.index'))
            ->assertOk()
            ->assertSee('&lt;script&gt;', false)
            ->assertDontSee('<script>alert("xss")</script>', false);

        $this->actingAs($this->reviewer('admin'))
            ->get(route('monitoring.attendance.index'))
            ->assertOk()
            ->assertSee('&lt;script&gt;', false)
            ->assertDontSee('<script>alert("xss")</script>', false);
    }

    #[DataProvider('invalidStartDates')]
    public function test_start_date_must_be_today(string $startDate): void
    {
        $this->freezeAtToday();
        [$student] = $this->student();

        $this->actingAs($student)
            ->post(route('student.attendance.permits.store'), [
                ...$this->payload(),
                'start_date' => $startDate,
                'end_date' => $startDate,
            ])
            ->assertSessionHasErrors([
                'start_date' => 'Tanggal mulai pengajuan harus hari ini.',
            ]);

        $this->assertDatabaseCount('attendance_permit_requests', 0);
        $this->assertDatabaseCount('attendance_permit_audit_events', 0);
    }

    public function test_end_date_cannot_be_before_the_start_date(): void
    {
        $this->freezeAtToday();
        [$student] = $this->student();

        $this->actingAs($student)
            ->post(route('student.attendance.permits.store'), [
                ...$this->payload(),
                'end_date' => '2026-12-19',
            ])
            ->assertSessionHasErrors([
                'end_date' => 'Tanggal akhir harus sama dengan atau setelah tanggal mulai.',
            ]);

        $this->assertDatabaseCount('attendance_permit_requests', 0);
    }

    public function test_invalid_evidence_and_unexpected_fields_are_rejected(): void
    {
        $this->freezeAtToday();
        [$student] = $this->student();

        $this->actingAs($student)
            ->post(route('student.attendance.permits.store'), [
                ...$this->payload(),
                'evidence' => UploadedFile::fake()->create('script.txt', 10, 'text/plain'),
            ])
            ->assertSessionHasErrors([
                'evidence' => 'Bukti harus berupa PDF, JPG, JPEG, atau PNG.',
            ]);

        $this->actingAs($student)
            ->post(route('student.attendance.permits.store'), [
                ...$this->payload(),
                'evidence' => UploadedFile::fake()->create('oversized.pdf', 5121, 'application/pdf'),
            ])
            ->assertSessionHasErrors([
                'evidence' => 'Ukuran bukti maksimal 5 MB.',
            ]);

        $this->actingAs($student)
            ->post(route('student.attendance.permits.store'), [
                ...$this->payload(),
                'status' => AttendancePermitRequest::STATUS_APPROVED,
            ])
            ->assertSessionHasErrors([
                'permit' => 'Permintaan memuat kolom yang tidak diizinkan.',
            ]);

        $this->assertDatabaseCount('attendance_permit_requests', 0);
        $this->assertDatabaseCount('attendance_permit_audit_events', 0);
    }

    public function test_student_cannot_submit_after_checking_in_today(): void
    {
        $this->freezeAtToday();
        [$student, $profile] = $this->student();
        $this->attendanceFor($profile, '2026-12-20');

        $this->actingAs($student)
            ->post(route('student.attendance.permits.store'), $this->payload())
            ->assertSessionHasErrors([
                'permit' => 'Pengajuan tidak dapat dibuat karena Anda sudah check-in hari ini.',
            ]);

        $this->assertDatabaseCount('attendance_permit_requests', 0);
        $this->assertDatabaseCount('attendance_records', 1);
    }

    #[DataProvider('blockingStatuses')]
    public function test_pending_or_approved_request_blocks_overlapping_submission(string $status): void
    {
        $this->freezeAtToday();
        [$student] = $this->student();
        $existing = app(AttendancePermitService::class)->submit($student, $this->payload());

        if ($status === AttendancePermitRequest::STATUS_APPROVED) {
            app(AttendancePermitService::class)->review($this->reviewer('admin'), $existing, $status);
        }

        $this->actingAs($student)
            ->post(route('student.attendance.permits.store'), $this->payload())
            ->assertSessionHasErrors([
                'end_date' => 'Rentang tanggal bertabrakan dengan pengajuan izin atau sakit yang masih aktif.',
            ]);

        $this->assertDatabaseCount('attendance_permit_requests', 1);
    }

    public function test_rejected_request_does_not_block_a_new_overlapping_submission(): void
    {
        $this->freezeAtToday();
        [$student] = $this->student();
        $existing = app(AttendancePermitService::class)->submit($student, $this->payload());
        app(AttendancePermitService::class)->review($this->reviewer('admin'), $existing, 'rejected', 'Bukti belum cukup.');

        $this->actingAs($student)
            ->post(route('student.attendance.permits.store'), $this->payload())
            ->assertRedirect(route('student.attendance.index'));

        $this->assertDatabaseCount('attendance_permit_requests', 2);
        $this->assertDatabaseHas('attendance_permit_requests', [
            'id' => $existing->getKey(),
            'status' => AttendancePermitRequest::STATUS_REJECTED,
        ]);
    }

    #[DataProvider('blockingStatuses')]
    public function test_pending_or_approved_request_blocks_check_in(string $status): void
    {
        $this->freezeAtToday();
        [$student] = $this->student();
        $permit = app(AttendancePermitService::class)->submit($student, $this->payload());

        if ($status === AttendancePermitRequest::STATUS_APPROVED) {
            app(AttendancePermitService::class)->review($this->reviewer('admin'), $permit, $status);
        }

        $this->actingAs($student)
            ->postJson(route('student.attendance.check-in'), [
                'latitude' => -6.272895,
                'longitude' => 106.821045,
                'gps_accuracy' => 10,
            ])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Check-in tidak dapat dicatat karena terdapat pengajuan izin atau sakit untuk tanggal ini.');

        $this->assertDatabaseCount('attendance_records', 0);
    }

    #[DataProvider('reviewerRoles')]
    public function test_admin_and_homeroom_teacher_can_review_any_students_request(string $role): void
    {
        $this->freezeAtToday();
        [$student, $profile] = $this->student();
        $this->placementFor($profile);
        $permit = app(AttendancePermitService::class)->submit(
            $student,
            $this->payload(AttendancePermitRequest::TYPE_IZIN, '2026-12-22'),
        );
        $reviewer = $this->reviewer($role);

        $this->actingAs($reviewer)
            ->get(route('monitoring.attendance.index', [
                'date' => '2026-12-20',
                'permit_type' => 'izin',
                'permit_status' => 'pending',
            ]))
            ->assertOk()
            ->assertSee('Pengajuan izin')
            ->assertSee('Siswa pengujian')
            ->assertSee('Simpan keputusan');

        $this->actingAs($reviewer)
            ->post(route('monitoring.attendance.permits.review', $permit), [
                'decision' => 'approved',
            ])
            ->assertRedirect(route('monitoring.attendance.index'))
            ->assertSessionHas('status', 'Keputusan pengajuan berhasil disimpan.');

        $this->assertDatabaseHas('attendance_permit_requests', [
            'id' => $permit->getKey(),
            'status' => AttendancePermitRequest::STATUS_APPROVED,
            'reviewer_user_id' => $reviewer->getKey(),
        ]);
        $this->assertDatabaseHas('attendance_permit_audit_events', [
            'attendance_permit_request_id' => $permit->getKey(),
            'action' => AttendancePermitAuditEvent::ACTION_APPROVED,
            'actor_user_id' => $reviewer->getKey(),
            'status_before' => AttendancePermitRequest::STATUS_PENDING,
            'status_after' => AttendancePermitRequest::STATUS_APPROVED,
        ]);

        $this->actingAs($reviewer)
            ->get(route('monitoring.attendance.index', [
                'date_from' => '2026-12-20',
                'date_to' => '2026-12-22',
                'permit_type' => 'izin',
                'permit_status' => 'approved',
            ]))
            ->assertOk()
            ->assertSee('Kategori Izin/Sakit disetujui per tanggal')
            ->assertSee('20-12-2026')
            ->assertSee('21-12-2026')
            ->assertSee('22-12-2026');
    }

    public function test_rejection_requires_a_note_and_a_second_reviewer_cannot_change_a_final_decision(): void
    {
        $this->freezeAtToday();
        [$student] = $this->student();
        $permit = app(AttendancePermitService::class)->submit($student, $this->payload());
        $admin = $this->reviewer('admin');
        $wali = $this->reviewer('wali_kelas');

        $this->actingAs($admin)
            ->post(route('monitoring.attendance.permits.review', $permit), [
                'decision' => 'rejected',
            ])
            ->assertSessionHasErrors([
                'review_note' => 'Catatan penolakan wajib diisi.',
            ]);

        $this->actingAs($admin)
            ->post(route('monitoring.attendance.permits.review', $permit), [
                'decision' => 'approved',
            ])
            ->assertRedirect();

        $this->actingAs($wali)
            ->post(route('monitoring.attendance.permits.review', $permit), [
                'decision' => 'rejected',
                'review_note' => 'Keputusan tidak dapat diubah.',
            ])
            ->assertSessionHasErrors('permit');

        $this->assertDatabaseHas('attendance_permit_requests', [
            'id' => $permit->getKey(),
            'status' => AttendancePermitRequest::STATUS_APPROVED,
            'reviewer_user_id' => $admin->getKey(),
        ]);
        $this->assertDatabaseCount('attendance_permit_audit_events', 2);
    }

    public function test_guest_and_student_cannot_access_reviewer_actions(): void
    {
        $this->freezeAtToday();
        [$student] = $this->student();
        $permit = app(AttendancePermitService::class)->submit($student, $this->payload());

        $this->get(route('monitoring.attendance.index'))
            ->assertRedirect(route('login'));

        $this->actingAs($student)
            ->post(route('monitoring.attendance.permits.review', $permit), [
                'decision' => 'approved',
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('attendance_permit_requests', [
            'id' => $permit->getKey(),
            'status' => AttendancePermitRequest::STATUS_PENDING,
        ]);
    }

    public function test_guest_is_redirected_and_role_policy_limits_permit_access(): void
    {
        $this->freezeAtToday();
        [$student] = $this->student();
        [$otherStudent] = $this->student('Siswa lain');
        $permit = app(AttendancePermitService::class)->submit($student, $this->payload());
        $admin = $this->reviewer('admin');
        $inactiveReviewer = $this->reviewer('wali_kelas');
        $inactiveReviewer->forceFill(['is_active' => false])->save();

        $this->post(route('student.attendance.permits.store'), $this->payload())
            ->assertRedirect(route('login'));

        $this->assertTrue($student->can('view', $permit));
        $this->assertFalse($otherStudent->can('view', $permit));
        $this->assertTrue($admin->can('view', $permit));
        $this->assertTrue($admin->can('review', $permit));
        $this->assertFalse($student->can('review', $permit));
        $this->assertFalse($inactiveReviewer->can('review', $permit));
    }

    public function test_approved_multi_day_request_is_listed_by_date_without_creating_attendance_records(): void
    {
        $this->freezeAtToday();
        [$student, $profile] = $this->student();
        $this->placementFor($profile);
        $permit = app(AttendancePermitService::class)->submit(
            $student,
            $this->payload(AttendancePermitRequest::TYPE_IZIN, '2026-12-22'),
        );
        app(AttendancePermitService::class)->review($this->reviewer('admin'), $permit, 'approved');

        $this->actingAs($this->reviewer('admin'))
            ->get(route('admin.reports.individual.show', ['student' => $profile->getKey()]))
            ->assertOk()
            ->assertSee('Izin/sakit disetujui')
            ->assertSee('20-12-2026')
            ->assertSee('21-12-2026')
            ->assertSee('22-12-2026')
            ->assertViewHas('report', function (array $report): bool {
                return $report['attendance_summary']['total_days'] === 3
                    && $report['attendance_summary']['checked_in'] === 0
                    && $report['permit_days']->count() === 3;
            });

        $admin = $this->reviewer('admin');
        $this->actingAs($admin)
            ->get(route('admin.reports.individual.excel', ['student' => $profile->getKey()]))
            ->assertOk();
        $this->actingAs($admin)
            ->get(route('admin.reports.individual.pdf', ['student' => $profile->getKey()]))
            ->assertOk();

        $this->assertDatabaseCount('attendance_records', 0);
    }

    public function test_pending_and_rejected_requests_do_not_appear_as_daily_report_categories(): void
    {
        $this->freezeAtToday();
        [$student, $profile] = $this->student();
        $this->placementFor($profile);
        $permit = app(AttendancePermitService::class)->submit($student, $this->payload());
        $admin = $this->reviewer('admin');

        $this->actingAs($admin)
            ->get(route('admin.reports.individual.show', ['student' => $profile->getKey()]))
            ->assertOk()
            ->assertViewHas('report', fn (array $report): bool => $report['attendance_summary']['total_days'] === 0
                && $report['permit_days']->isEmpty());

        app(AttendancePermitService::class)->review($admin, $permit, 'rejected', 'Alasan penolakan sintetis.');

        $this->actingAs($admin)
            ->get(route('admin.reports.individual.show', ['student' => $profile->getKey()]))
            ->assertOk()
            ->assertViewHas('report', fn (array $report): bool => $report['attendance_summary']['total_days'] === 0
                && $report['permit_days']->isEmpty());

        $this->assertDatabaseCount('attendance_records', 0);
    }

    public function test_attendance_permit_request_details_cannot_be_mutated_after_submission(): void
    {
        $this->freezeAtToday();
        [$student] = $this->student();
        $permit = app(AttendancePermitService::class)->submit($student, $this->payload());

        $this->expectException(\LogicException::class);
        $permit->forceFill(['reason' => 'Alasan diubah'])->save();
    }

    public function test_attendance_permit_audit_events_cannot_be_updated_or_deleted_through_the_model(): void
    {
        $this->freezeAtToday();
        [$student] = $this->student();
        $permit = app(AttendancePermitService::class)->submit($student, $this->payload());
        $event = AttendancePermitAuditEvent::query()
            ->where('attendance_permit_request_id', $permit->getKey())
            ->firstOrFail();

        try {
            $event->forceFill(['reason' => 'Alasan audit diubah'])->save();
            $this->fail('Audit events must reject updates.');
        } catch (\LogicException) {
        }

        try {
            $event->delete();
            $this->fail('Audit events must reject deletes.');
        } catch (\LogicException) {
        }

        $this->assertDatabaseCount('attendance_permit_audit_events', 1);
    }

    private function freezeAtToday(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-20 09:00:00', 'Asia/Jakarta'));
    }

    /**
     * @return array{0: User, 1: StudentProfile}
     */
    private function student(string $name = 'Siswa pengujian'): array
    {
        $nis = '990'.str_pad((string) ++$this->studentSequence, 5, '0', STR_PAD_LEFT);
        $user = User::factory()->create([
            'name' => $name,
            'nis' => $nis,
            'role' => 'siswa',
            'is_active' => true,
            'activated_at' => now(config('app.timezone')),
        ]);
        $profile = StudentProfile::query()->create([
            'user_id' => $user->getKey(),
            'nis' => $nis,
            'full_name' => $name,
        ]);

        return [$user, $profile];
    }

    private function reviewer(string $role): User
    {
        return User::factory()->create([
            'name' => $role === 'admin' ? 'Admin pengujian' : 'Wali pengujian',
            'role' => $role,
            'is_active' => true,
            'activated_at' => now(config('app.timezone')),
        ]);
    }

    private function payload(string $type = 'izin', string $endDate = '2026-12-20'): array
    {
        return [
            'type' => $type,
            'start_date' => '2026-12-20',
            'end_date' => $endDate,
            'reason' => 'Alasan pengajuan sintetis.',
        ];
    }

    private function placementFor(StudentProfile $profile): StudentPlacement
    {
        $year = AcademicYear::query()->create([
            'name' => '2026/2027 uji '.$profile->getKey(),
            'starts_on' => '2026-07-01',
            'ends_on' => '2027-06-30',
            'is_active' => true,
        ]);
        $company = Company::query()->create([
            'code' => 'PERMIT-'.$profile->getKey(),
            'name' => 'Perusahaan pengujian',
        ]);

        return StudentPlacement::query()->create([
            'student_profile_id' => $profile->getKey(),
            'company_id' => $company->getKey(),
            'academic_year_id' => $year->getKey(),
            'starts_on' => '2026-07-01',
            'ends_on' => '2027-06-30',
            'status' => 'active',
        ]);
    }

    private function attendanceFor(StudentProfile $profile, string $date): AttendanceRecord
    {
        $placement = $this->placementFor($profile);

        return AttendanceRecord::query()->create([
            'student_profile_id' => $profile->getKey(),
            'student_placement_id' => $placement->getKey(),
            'attendance_date' => $date,
            'checked_in_at' => $date.' 08:00:00',
            'status' => 'checked_in',
        ]);
    }
}

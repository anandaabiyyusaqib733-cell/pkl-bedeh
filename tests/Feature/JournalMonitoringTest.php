<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Journal\Models\StudentJournal;
use App\Modules\Students\Models\SchoolClass;
use App\Modules\Students\Models\StudentProfile;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class JournalMonitoringTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_monitor_all_classes_with_accurate_status_statistics(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $classA = SchoolClass::query()->create(['name' => 'XII BD 1']);
        $classB = SchoolClass::query()->create(['name' => 'XII BD 2']);
        $profileA = $this->student('Siswa Alfa', '10000001', $classA);
        $profileB = $this->student('Siswa Beta', '10000002', $classB);

        $this->journal($profileA, ['activity_date' => '2026-12-01', 'title' => 'Draft Alfa']);
        $this->journal($profileA, [
            'activity_date' => '2026-12-02',
            'title' => 'Submitted Alfa',
            'status' => StudentJournal::STATUS_SUBMITTED,
        ]);
        $this->journal($profileA, [
            'activity_date' => '2026-12-03',
            'title' => 'Under review Alfa',
            'status' => StudentJournal::STATUS_UNDER_REVIEW,
        ]);
        $this->journal($profileB, [
            'activity_date' => '2026-12-04',
            'title' => 'Revisi Beta',
            'status' => StudentJournal::STATUS_REVISION_REQUIRED,
        ]);
        $this->journal($profileB, [
            'activity_date' => '2026-12-05',
            'title' => 'Approved Beta',
            'status' => StudentJournal::STATUS_APPROVED,
        ]);

        $response = $this->actingAs($admin)
            ->get(route('monitoring.journals.index'))
            ->assertOk()
            ->assertViewIs('journal.monitoring.index')
            ->assertSee('Pantau aktivitas dan perkembangan jurnal kegiatan siswa PKL.')
            ->assertSee('Draft Alfa')
            ->assertSee('Approved Beta')
            ->assertSee('Monitoring Jurnal');

        $response->assertViewHas('stats', fn (array $stats): bool => $stats === [
            'total' => 5,
            'draft' => 1,
            'waiting_review' => 2,
            'revision_required' => 1,
            'approved' => 1,
        ]);
    }

    public function test_admin_can_search_students_and_combine_class_student_status_and_date_filters(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $classA = SchoolClass::query()->create(['name' => 'XII BD 1']);
        $classB = SchoolClass::query()->create(['name' => 'XII BD 2']);
        $targetProfile = $this->student('Alya Pratama', '10000011', $classA);
        $classmateProfile = $this->student('Bima Pratama', '10000012', $classA);
        $otherClassProfile = $this->student('Citra Pratama', '10000013', $classB);
        $target = $this->journal($targetProfile, [
            'activity_date' => '2026-12-10',
            'title' => 'Laporan utama Alya',
            'status' => StudentJournal::STATUS_SUBMITTED,
        ]);
        $this->journal($targetProfile, [
            'activity_date' => '2026-12-11',
            'title' => 'Laporan di luar rentang',
            'status' => StudentJournal::STATUS_SUBMITTED,
        ]);
        $this->journal($targetProfile, [
            'activity_date' => '2026-12-12',
            'title' => 'Laporan status berbeda',
            'status' => StudentJournal::STATUS_DRAFT,
        ]);
        $this->journal($classmateProfile, [
            'activity_date' => '2026-12-10',
            'title' => 'Laporan utama rekan',
            'status' => StudentJournal::STATUS_SUBMITTED,
        ]);
        $this->journal($otherClassProfile, [
            'activity_date' => '2026-12-10',
            'title' => 'Laporan utama kelas lain',
            'status' => StudentJournal::STATUS_SUBMITTED,
        ]);

        $this->actingAs($admin)
            ->get(route('monitoring.journals.index', [
                'student' => '10000011',
                'student_profile_id' => $targetProfile->getKey(),
                'class_id' => $classA->getKey(),
                'status' => StudentJournal::STATUS_SUBMITTED,
                'date_from' => '2026-12-10',
                'date_to' => '2026-12-10',
                'q' => 'Laporan utama',
            ]))
            ->assertOk()
            ->assertSee($target->title)
            ->assertDontSee('Laporan di luar rentang')
            ->assertDontSee('Laporan status berbeda')
            ->assertDontSee('Laporan utama rekan')
            ->assertDontSee('Laporan utama kelas lain')
            ->assertViewHas('stats', fn (array $stats): bool => $stats === [
                'total' => 1,
                'draft' => 0,
                'waiting_review' => 1,
                'revision_required' => 0,
                'approved' => 0,
            ]);

        $this->actingAs($admin)
            ->get(route('monitoring.journals.index', ['student' => 'Alya Pratama']))
            ->assertOk()
            ->assertSee('Laporan utama Alya')
            ->assertSee('Laporan di luar rentang')
            ->assertDontSee('Laporan utama rekan');
    }

    public function test_wali_filters_and_student_options_remain_inside_assigned_class(): void
    {
        $wali = User::factory()->create(['role' => 'wali_kelas']);
        $assignedClass = SchoolClass::query()->create([
            'name' => 'XII BD Wali',
            'wali_user_id' => $wali->getKey(),
        ]);
        $outsideClass = SchoolClass::query()->create(['name' => 'XII BD Lain']);
        $assignedProfile = $this->student('Siswa Binaan', '10000021', $assignedClass);
        $outsideProfile = $this->student('Siswa Luar', '10000022', $outsideClass);
        $assignedJournal = $this->journal($assignedProfile, ['title' => 'Jurnal binaan']);
        $outsideJournal = $this->journal($outsideProfile, [
            'activity_date' => '2026-12-02',
            'title' => 'Jurnal luar kelas',
        ]);

        $response = $this->actingAs($wali)
            ->get(route('monitoring.journals.index'))
            ->assertOk()
            ->assertViewIs('journal.monitoring.index')
            ->assertSee($assignedJournal->title)
            ->assertDontSee($outsideJournal->title)
            ->assertSee('Siswa Binaan')
            ->assertDontSee('Siswa Luar');

        $response->assertViewHas(
            'classes',
            fn ($classes): bool => $classes->modelKeys() === [$assignedClass->getKey()],
        );
        $response->assertViewHas(
            'students',
            fn ($students): bool => $students->modelKeys() === [$assignedProfile->getKey()],
        );
        $response->assertViewHas('stats', fn (array $stats): bool => $stats['total'] === 1);

        $tamperedResponse = $this->actingAs($wali)
            ->get(route('monitoring.journals.index', [
                'class_id' => $outsideClass->getKey(),
                'student_profile_id' => $outsideProfile->getKey(),
            ]))
            ->assertOk()
            ->assertDontSee($assignedJournal->title)
            ->assertDontSee($outsideJournal->title)
            ->assertDontSee('Siswa Luar');

        $tamperedResponse->assertViewHas('stats', fn (array $stats): bool => $stats['total'] === 0);
    }

    public function test_monitoring_pagination_preserves_active_filters(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $profile = $this->student('Siswa Pagination', '10000031');

        for ($day = 1; $day <= 26; $day++) {
            $date = CarbonImmutable::parse('2026-12-01')->addDays($day - 1)->toDateString();
            $this->journal($profile, [
                'activity_date' => $date,
                'title' => 'Jurnal pagination '.$day,
            ]);
        }

        $this->actingAs($admin)
            ->get(route('monitoring.journals.index', [
                'student_profile_id' => $profile->getKey(),
                'status' => StudentJournal::STATUS_DRAFT,
                'date_from' => '2026-12-01',
                'date_to' => '2026-12-31',
            ]))
            ->assertOk()
            ->assertSee('page=2', false)
            ->assertSee('date_from=2026-12-01', false)
            ->assertViewHas('journals', fn ($journals): bool => $journals->total() === 26
                && $journals->perPage() === 25
                && $journals->lastPage() === 2);
    }

    public function test_monitoring_rejects_reversed_activity_date_ranges(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('monitoring.journals.index', [
                'date_from' => '2026-12-20',
                'date_to' => '2026-12-01',
            ]))
            ->assertSessionHasErrors('date_to');
    }

    public function test_empty_monitoring_state_has_zero_statistics(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)
            ->get(route('monitoring.journals.index'))
            ->assertOk()
            ->assertSee('Tidak ada jurnal yang cocok.');

        $response->assertViewHas('stats', fn (array $stats): bool => $stats === [
            'total' => 0,
            'draft' => 0,
            'waiting_review' => 0,
            'revision_required' => 0,
            'approved' => 0,
        ]);
    }

    public function test_monitoring_detail_shows_identity_times_and_optional_photo(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $class = SchoolClass::query()->create(['name' => 'XII BD Detail']);
        $profile = $this->student('Siswa Detail', '10000041', $class);
        Storage::fake('local');
        $photoPath = UploadedFile::fake()->image('jurnal.jpg')->store('journals', 'local');
        $withPhoto = $this->journal($profile, [
            'title' => 'Jurnal dengan dokumentasi',
            'competencies' => 'Mengolah data.',
            'obstacles' => 'Akses jaringan terbatas.',
            'photo_path' => $photoPath,
        ]);
        $withoutPhoto = $this->journal($profile, [
            'activity_date' => '2026-12-02',
            'title' => 'Jurnal tanpa dokumentasi',
        ]);

        $this->actingAs($admin)
            ->get(route('monitoring.journals.show', $withPhoto))
            ->assertOk()
            ->assertSee('Siswa Detail')
            ->assertSee('10000041')
            ->assertSee('XII BD Detail')
            ->assertSee('Mengolah data.')
            ->assertSee('Akses jaringan terbatas.')
            ->assertSee('Dokumentasi')
            ->assertSee(route('monitoring.journals.photo', $withPhoto), false)
            ->assertSee('Dibuat')
            ->assertSee('Terakhir diperbarui');

        $this->actingAs($admin)
            ->get(route('monitoring.journals.show', $withoutPhoto))
            ->assertOk()
            ->assertSee($withoutPhoto->title)
            ->assertDontSee('Dokumentasi');
    }

    public function test_admin_can_approve_a_submitted_journal_and_monitor_the_updated_status(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $profile = $this->student('Siswa Disetujui', '10000051');
        $journal = $this->journal($profile, [
            'title' => 'Jurnal untuk disetujui',
            'status' => StudentJournal::STATUS_SUBMITTED,
        ]);

        $this->actingAs($admin)
            ->get(route('monitoring.journals.show', $journal))
            ->assertOk()
            ->assertSee('Setujui Jurnal')
            ->assertSee('Minta Revisi')
            ->assertSee('Minta Revisi Jurnal')
            ->assertSee('Kirim Permintaan Revisi');

        $this->actingAs($admin)
            ->post(route('monitoring.journals.approve', $journal))
            ->assertRedirect(route('monitoring.journals.show', $journal))
            ->assertSessionHas('status', 'Jurnal berhasil disetujui.');

        $this->assertSame(StudentJournal::STATUS_APPROVED, $journal->fresh()->status);
        $this->assertDatabaseHas('student_journal_status_histories', [
            'student_journal_id' => $journal->getKey(),
            'from_status' => StudentJournal::STATUS_SUBMITTED,
            'to_status' => StudentJournal::STATUS_APPROVED,
            'actor_user_id' => $admin->getKey(),
            'actor_name' => $admin->name,
            'note' => null,
        ]);

        $this->actingAs($admin)
            ->get(route('monitoring.journals.index', ['status' => StudentJournal::STATUS_APPROVED]))
            ->assertOk()
            ->assertSee($journal->title)
            ->assertViewHas('stats', fn (array $stats): bool => $stats['approved'] === 1
                && $stats['waiting_review'] === 0);

        $this->actingAs($admin)
            ->get(route('monitoring.journals.show', $journal))
            ->assertOk()
            ->assertSee('Riwayat pemeriksaan')
            ->assertSee($admin->name)
            ->assertSee('Submitted')
            ->assertSee('Approved')
            ->assertSee('Pemeriksa')
            ->assertDontSee('Setujui Jurnal');

        $this->actingAs($admin)
            ->post(route('monitoring.journals.approve', $journal))
            ->assertSessionHasErrors('journal');

        $this->assertDatabaseCount('student_journal_status_histories', 1);
    }

    public function test_admin_must_provide_a_revision_note_and_only_the_server_selected_status_is_saved(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $profile = $this->student('Siswa Revisi', '10000052');
        $journal = $this->journal($profile, [
            'title' => 'Jurnal perlu revisi',
            'status' => StudentJournal::STATUS_SUBMITTED,
        ]);

        $this->actingAs($admin)
            ->post(route('monitoring.journals.request-revision', $journal))
            ->assertSessionHasErrors(['note' => 'Catatan revisi wajib diisi.']);

        $this->assertSame(StudentJournal::STATUS_SUBMITTED, $journal->fresh()->status);
        $this->assertDatabaseCount('student_journal_status_histories', 0);

        $note = '<script>alert("x")</script>Tambahkan hasil pekerjaan yang lebih terukur.';
        $this->actingAs($admin)
            ->post(route('monitoring.journals.request-revision', $journal), [
                'note' => $note,
                'status' => StudentJournal::STATUS_APPROVED,
            ])
            ->assertRedirect(route('monitoring.journals.show', $journal))
            ->assertSessionHas('status', 'Permintaan revisi berhasil dikirim kepada siswa.');

        $this->assertSame(StudentJournal::STATUS_REVISION_REQUIRED, $journal->fresh()->status);
        $this->assertDatabaseHas('student_journal_status_histories', [
            'student_journal_id' => $journal->getKey(),
            'from_status' => StudentJournal::STATUS_SUBMITTED,
            'to_status' => StudentJournal::STATUS_REVISION_REQUIRED,
            'actor_user_id' => $admin->getKey(),
            'note' => $note,
        ]);

        $this->actingAs($admin)
            ->get(route('monitoring.journals.index', ['status' => StudentJournal::STATUS_REVISION_REQUIRED]))
            ->assertOk()
            ->assertSee($journal->title)
            ->assertViewHas('stats', fn (array $stats): bool => $stats['revision_required'] === 1
                && $stats['waiting_review'] === 0);
    }

    public function test_wali_can_review_only_journals_in_the_assigned_class(): void
    {
        $wali = User::factory()->create(['role' => 'wali_kelas']);
        $assignedClass = SchoolClass::query()->create([
            'name' => 'XII BD Review',
            'wali_user_id' => $wali->getKey(),
        ]);
        $outsideClass = SchoolClass::query()->create(['name' => 'XII BD Outside']);
        $assignedProfile = $this->student('Siswa Binaan', '10000053', $assignedClass);
        $outsideProfile = $this->student('Siswa Luar', '10000054', $outsideClass);
        $assignedJournal = $this->journal($assignedProfile, [
            'title' => 'Jurnal untuk wali',
            'status' => StudentJournal::STATUS_SUBMITTED,
        ]);
        $assignedRevisionJournal = $this->journal($assignedProfile, [
            'activity_date' => '2026-12-02',
            'title' => 'Jurnal yang perlu diperbaiki wali',
            'status' => StudentJournal::STATUS_SUBMITTED,
        ]);
        $outsideJournal = $this->journal($outsideProfile, [
            'title' => 'Jurnal luar cakupan',
            'status' => StudentJournal::STATUS_SUBMITTED,
        ]);

        $this->actingAs($wali)
            ->post(route('monitoring.journals.approve', $assignedJournal))
            ->assertRedirect(route('monitoring.journals.show', $assignedJournal));

        $this->assertSame(StudentJournal::STATUS_APPROVED, $assignedJournal->fresh()->status);

        $this->actingAs($wali)
            ->post(route('monitoring.journals.request-revision', $assignedRevisionJournal), [
                'note' => 'Tambahkan uraian hasil pekerjaan.',
            ])
            ->assertRedirect(route('monitoring.journals.show', $assignedRevisionJournal));

        $this->assertSame(StudentJournal::STATUS_REVISION_REQUIRED, $assignedRevisionJournal->fresh()->status);

        $this->actingAs($wali)
            ->post(route('monitoring.journals.request-revision', $outsideJournal), ['note' => 'Perbaiki.'])
            ->assertNotFound();

        $this->assertSame(StudentJournal::STATUS_SUBMITTED, $outsideJournal->fresh()->status);
    }

    public function test_student_cannot_use_journal_review_endpoints(): void
    {
        $profile = $this->student('Siswa Bukan Pemeriksa', '10000055');
        $student = $profile->user;
        $journal = $this->journal($profile, ['status' => StudentJournal::STATUS_SUBMITTED]);

        $this->actingAs($student)
            ->post(route('monitoring.journals.approve', $journal))
            ->assertForbidden();

        $this->assertSame(StudentJournal::STATUS_SUBMITTED, $journal->fresh()->status);
        $this->assertDatabaseCount('student_journal_status_histories', 0);
    }

    private function student(string $name, string $nis, ?SchoolClass $schoolClass = null): StudentProfile
    {
        $user = User::factory()->create(['name' => $name, 'role' => 'siswa']);

        return StudentProfile::query()->create([
            'user_id' => $user->getKey(),
            'nis' => $nis,
            'full_name' => $name,
            'school_class_id' => $schoolClass?->getKey(),
        ]);
    }

    private function journal(StudentProfile $profile, array $attributes = []): StudentJournal
    {
        $attributes = array_merge([
            'activity_date' => '2026-12-01',
            'title' => 'Jurnal kegiatan',
            'description' => 'Deskripsi kegiatan.',
        ], $attributes);
        $status = $attributes['status'] ?? StudentJournal::STATUS_DRAFT;
        $photoPath = $attributes['photo_path'] ?? null;
        unset($attributes['status'], $attributes['photo_path']);

        $journal = $profile->journals()->create($attributes);
        $protectedAttributes = array_filter([
            'status' => $status,
            'photo_path' => $photoPath,
        ], fn ($value): bool => $value !== null);

        if ($protectedAttributes !== []) {
            $journal->forceFill($protectedAttributes)->save();
        }

        return $journal->fresh();
    }
}

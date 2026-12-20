<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Feedback\Models\StudentFeedback;
use App\Modules\Students\Models\AcademicYear;
use App\Modules\Students\Models\SchoolClass;
use App\Modules\Students\Models\StudentProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AdminFeedbackTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_review_feedback_with_student_identity_and_latest_first(): void
    {
        $admin = $this->createAdmin();
        $academicYear = $this->createAcademicYear();
        $schoolClass = $this->createSchoolClass($academicYear, 'XI RPL', 'XI-RPL');
        $profile = $this->createStudentProfile('Alya Pratama', '141001', $schoolClass);
        $secondProfile = $this->createStudentProfile('Bima Santoso', '141002', $schoolClass);

        $this->travelTo(Carbon::parse('2026-12-19 08:15:00', 'Asia/Jakarta'));
        $olderFeedback = $this->createFeedback($profile, 'kritik', 'Masalah jadwal', 'Jadwal belum diperbarui.');
        $this->travelTo(Carbon::parse('2026-12-20 09:30:00', 'Asia/Jakarta'));
        $newerFeedback = $this->createFeedback($secondProfile, 'saran', 'Saran orientasi', 'Tambahkan pengenalan tempat PKL.');

        $response = $this->actingAs($admin)->get(route('admin.feedback.index'));

        $response->assertOk()
            ->assertSee('Hasil Kritik & Saran')
            ->assertSee('Alya Pratama')
            ->assertSee('141001')
            ->assertSee('Bima Santoso')
            ->assertSee('141002')
            ->assertSee('XI RPL')
            ->assertSee('Saran orientasi')
            ->assertSee('Tambahkan pengenalan tempat PKL.')
            ->assertSee('Baru')
            ->assertSee('Semua status')
            ->assertSeeText('Jumlah berdasarkan kategori')
            ->assertSeeText('2 masukan')
            ->assertSee(route('admin.feedback.index'), false)
            ->assertDontSee('Status tindak lanjut belum tersedia');
        $response->assertViewHas('feedbackItems', fn ($feedbackItems): bool => $feedbackItems->total() === 2
            && $feedbackItems->getCollection()->pluck('id')->all() === [$newerFeedback->getKey(), $olderFeedback->getKey()]);
        $response->assertViewHas('summary', fn (array $summary): bool => $summary['total'] === 2
            && $summary['latest_at']->equalTo($newerFeedback->created_at)
            && $summary['categories'] === [
                ['label' => 'Kritik', 'count' => 1],
                ['label' => 'Saran', 'count' => 1],
            ]);
    }

    public function test_admin_can_search_feedback_by_student_name_or_nis(): void
    {
        $admin = $this->createAdmin();
        $firstProfile = $this->createStudentProfile('Nadia Putri', '141011');
        $secondProfile = $this->createStudentProfile('Bima Santoso', '141012');
        $this->createFeedback($firstProfile, 'kritik', 'Masukan Nadia', 'Isi milik Nadia.');
        $this->createFeedback($secondProfile, 'saran', 'Masukan Bima', 'Isi milik Bima.');
        $this->actingAs($admin);

        $this->get(route('admin.feedback.index', ['search' => 'Nadia Putri']))
            ->assertOk()
            ->assertViewHas('feedbackItems', fn ($feedbackItems): bool => $feedbackItems->total() === 1)
            ->assertSee('Masukan Nadia')
            ->assertDontSee('Masukan Bima');

        $this->get(route('admin.feedback.index', ['search' => '141012']))
            ->assertOk()
            ->assertViewHas('feedbackItems', fn ($feedbackItems): bool => $feedbackItems->total() === 1)
            ->assertSee('Masukan Bima')
            ->assertDontSee('Masukan Nadia');
    }

    public function test_admin_can_filter_feedback_by_class_category_and_date_range(): void
    {
        $admin = $this->createAdmin();
        $academicYear = $this->createAcademicYear();
        $firstClass = $this->createSchoolClass($academicYear, 'XI RPL', 'XI-RPL');
        $secondClass = $this->createSchoolClass($academicYear, 'XI TKJ', 'XI-TKJ');
        $targetProfile = $this->createStudentProfile('Siswa Target', '141021', $firstClass);
        $otherClassProfile = $this->createStudentProfile('Siswa Kelas Lain', '141022', $secondClass);

        $this->travelTo(Carbon::parse('2026-12-19 10:00:00', 'Asia/Jakarta'));
        $target = $this->createFeedback($targetProfile, 'kritik', 'Masukan target', 'Masuk dalam filter.');
        $this->travelTo(Carbon::parse('2026-12-18 10:00:00', 'Asia/Jakarta'));
        $this->createFeedback($targetProfile, 'kritik', 'Masukan tanggal lama', 'Di luar rentang tanggal.');
        $this->travelTo(Carbon::parse('2026-12-19 11:00:00', 'Asia/Jakarta'));
        $this->createFeedback($targetProfile, 'saran', 'Masukan kategori lain', 'Kategori berbeda.');
        $this->createFeedback($otherClassProfile, 'kritik', 'Masukan kelas lain', 'Kelas berbeda.');

        $this->actingAs($admin)
            ->get(route('admin.feedback.index', [
                'class_id' => $firstClass->getKey(),
                'category' => 'kritik',
                'date_from' => '2026-12-19',
                'date_to' => '2026-12-19',
            ]))
            ->assertOk()
            ->assertViewHas('feedbackItems', fn ($feedbackItems): bool => $feedbackItems->total() === 1
                && $feedbackItems->getCollection()->first()->getKey() === $target->getKey())
            ->assertSee('Masukan target')
            ->assertDontSee('Masukan tanggal lama')
            ->assertDontSee('Masukan kategori lain')
            ->assertDontSee('Masukan kelas lain');
    }

    public function test_feedback_pagination_preserves_active_filters(): void
    {
        $admin = $this->createAdmin();
        $profile = $this->createStudentProfile('Siswa Paginasi', '141031');

        foreach (range(1, 26) as $number) {
            $this->createFeedback($profile, 'saran', 'Masukan halaman '.$number, 'Isi paginasi '.$number.'.');
        }

        $response = $this->actingAs($admin)->get(route('admin.feedback.index', [
            'search' => 'Paginasi',
            'category' => 'saran',
            'page' => 2,
        ]));

        $response->assertOk()
            ->assertSee('search=Paginasi', false)
            ->assertSee('category=saran', false)
            ->assertViewHas('feedbackItems', fn ($feedbackItems): bool => $feedbackItems->total() === 26
                && $feedbackItems->currentPage() === 2
                && $feedbackItems->count() === 1);
    }

    public function test_admin_can_view_full_feedback_detail_and_escaped_content(): void
    {
        $admin = $this->createAdmin();
        $academicYear = $this->createAcademicYear();
        $schoolClass = $this->createSchoolClass($academicYear, 'XII BD', 'XII-BD');
        $profile = $this->createStudentProfile('Raka Pradana', '141041', $schoolClass);
        $message = str_repeat('Masukan terperinci untuk pelaksanaan PKL. ', 6).'<script>alert(1)</script>';
        $this->travelTo(Carbon::parse('2026-12-20 13:45:00', 'Asia/Jakarta'));
        $feedback = $this->createFeedback($profile, 'kendala', 'Kendala pembimbing', $message);

        $this->actingAs($admin)
            ->get(route('admin.feedback.index'))
            ->assertOk()
            ->assertDontSee('alert(1)');

        $this->get(route('admin.feedback.show', $feedback))
            ->assertOk()
            ->assertSee('Raka Pradana')
            ->assertSee('141041')
            ->assertSee('XII BD')
            ->assertSee('Kendala pembimbing')
            ->assertSee($message)
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('Tindak lanjut internal')
            ->assertDontSee('Status tindak lanjut belum tersedia');
    }

    public function test_admin_can_update_feedback_status_and_internal_note_without_changing_student_content(): void
    {
        $admin = $this->createAdmin();
        $profile = $this->createStudentProfile('Siswa Status', '141061');
        $feedback = $this->createFeedback($profile, 'kendala', 'Jadwal bermasalah', 'Jadwal PKL belum diperbarui.');
        $this->travelTo(Carbon::parse('2026-12-20 15:10:00', 'Asia/Jakarta'));

        $response = $this->actingAs($admin)->patch(route('admin.feedback.status.update', $feedback), [
            'status' => 'followed_up',
            'internal_note' => 'Koordinasi dengan pembimbing sudah dilakukan. <script>alert(2)</script>',
        ]);

        $response->assertRedirect(route('admin.feedback.show', $feedback))
            ->assertSessionHas('status', 'Status tindak lanjut berhasil diperbarui.');
        $this->assertDatabaseHas('student_feedback', [
            'id' => $feedback->getKey(),
            'status' => 'followed_up',
            'internal_note' => 'Koordinasi dengan pembimbing sudah dilakukan. <script>alert(2)</script>',
            'status_updated_by_user_id' => $admin->getKey(),
        ]);

        $feedback->refresh();
        $this->assertSame('Jadwal bermasalah', $feedback->subject);
        $this->assertSame('Jadwal PKL belum diperbarui.', $feedback->message);
        $this->assertSame('2026-12-20 15:10:00', $feedback->status_updated_at->copy()->setTimezone('Asia/Jakarta')->format('Y-m-d H:i:s'));

        $this->get(route('admin.feedback.show', $feedback))
            ->assertOk()
            ->assertSee('Ditindaklanjuti')
            ->assertSee('Koordinasi dengan pembimbing sudah dilakukan.')
            ->assertSee($admin->name)
            ->assertSee('&lt;script&gt;alert(2)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(2)</script>', false);
    }

    public function test_admin_can_filter_feedback_by_follow_up_status(): void
    {
        $admin = $this->createAdmin();
        $profile = $this->createStudentProfile('Siswa Status', '141062');
        $newFeedback = $this->createFeedback($profile, 'kritik', 'Masukan baru', 'Belum ditinjau.');
        $underReviewFeedback = $this->createFeedback($profile, 'saran', 'Masukan ditinjau', 'Sedang ditinjau.');
        $underReviewFeedback->forceFill(['status' => 'under_review'])->save();

        $response = $this->actingAs($admin)
            ->get(route('admin.feedback.index', ['status' => 'under_review']));

        $response->assertOk()
            ->assertSee('Masukan ditinjau')
            ->assertSee('Sedang Ditinjau')
            ->assertDontSee('Masukan baru')
            ->assertViewHas('feedbackItems', fn ($feedbackItems): bool => $feedbackItems->total() === 1
                && $feedbackItems->getCollection()->first()->getKey() === $underReviewFeedback->getKey());
        $this->assertSame('new', $newFeedback->fresh()->status);
    }

    public function test_student_cannot_see_internal_feedback_notes(): void
    {
        $profile = $this->createStudentProfile('Siswa Privasi', '141063');
        $feedback = $this->createFeedback($profile, 'saran', 'Saran jadwal', 'Saran publik dari siswa.');
        $feedback->forceFill([
            'status' => 'under_review',
            'internal_note' => 'CATATAN-INTERNAL-ADMIN-RAHASIA',
        ])->save();

        $this->actingAs($profile->user)
            ->get(route('student.feedback.index'))
            ->assertOk()
            ->assertSee('Saran publik dari siswa.')
            ->assertDontSee('CATATAN-INTERNAL-ADMIN-RAHASIA');
    }

    public function test_admin_cannot_save_an_invalid_feedback_status(): void
    {
        $admin = $this->createAdmin();
        $profile = $this->createStudentProfile('Siswa Validasi Status', '141064');
        $feedback = $this->createFeedback($profile, 'kritik', 'Masukan tervalidasi', 'Isi asli.');

        $this->actingAs($admin)
            ->from(route('admin.feedback.show', $feedback))
            ->patch(route('admin.feedback.status.update', $feedback), [
                'status' => 'invalid',
                'internal_note' => 'Tidak boleh tersimpan.',
            ])
            ->assertRedirect(route('admin.feedback.show', $feedback))
            ->assertSessionHasErrors('status');
        $this->assertDatabaseHas('student_feedback', [
            'id' => $feedback->getKey(),
            'status' => 'new',
            'internal_note' => null,
            'status_updated_by_user_id' => null,
        ]);
    }

    public function test_feedback_page_shows_empty_state_when_no_feedback_exists(): void
    {
        $this->actingAs($this->createAdmin())
            ->get(route('admin.feedback.index'))
            ->assertOk()
            ->assertSee('Belum ada kritik dan saran')
            ->assertSee('Belum ada masukan')
            ->assertDontSee('Status tindak lanjut belum tersedia');
    }

    public function test_guest_student_and_wali_kelas_cannot_access_admin_feedback(): void
    {
        $profile = $this->createStudentProfile('Siswa Uji Akses', '141051');
        $feedback = $this->createFeedback($profile, 'saran', 'Masukan akses', 'Isi untuk uji akses.');

        $this->get(route('admin.feedback.index'))->assertRedirect(route('login'));
        $this->get(route('admin.feedback.show', $feedback))->assertRedirect(route('login'));
        $this->patch(route('admin.feedback.status.update', $feedback), [
            'status' => 'followed_up',
            'internal_note' => 'Guest update.',
        ])->assertRedirect(route('login'));

        $wali = User::factory()->create([
            'name' => 'Wali Kelas',
            'role' => 'wali_kelas',
            'is_active' => true,
            'activated_at' => now(),
        ]);

        foreach ([$profile->user, $wali] as $user) {
            $this->actingAs($user)
                ->get(route('admin.feedback.index'))
                ->assertForbidden();
            $this->get(route('admin.feedback.show', $feedback))
                ->assertForbidden();
            $this->patch(route('admin.feedback.status.update', $feedback), [
                'status' => 'followed_up',
                'internal_note' => 'Unauthorized update.',
            ])->assertForbidden();
        }
    }

    public function test_invalid_feedback_date_range_returns_to_clean_list_with_errors(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->get(route('admin.feedback.index', [
                'date_from' => '2026-12-20',
                'date_to' => '2026-12-19',
            ]))
            ->assertRedirect(route('admin.feedback.index'))
            ->assertSessionHasErrors('date_to');
    }

    private function createAdmin(): User
    {
        return User::factory()->create([
            'name' => 'Admin Penguji',
            'role' => 'admin',
            'is_active' => true,
            'activated_at' => now(),
        ]);
    }

    private function createAcademicYear(): AcademicYear
    {
        return AcademicYear::query()->create([
            'name' => '2026/2027',
            'starts_on' => '2026-08-01',
            'ends_on' => '2027-07-31',
            'is_active' => true,
        ]);
    }

    private function createSchoolClass(AcademicYear $academicYear, string $name, string $code): SchoolClass
    {
        return SchoolClass::query()->create([
            'name' => $name,
            'code' => $code,
            'academic_year_id' => $academicYear->getKey(),
        ]);
    }

    private function createStudentProfile(string $name, string $nis, ?SchoolClass $schoolClass = null): StudentProfile
    {
        $user = User::factory()->create([
            'name' => $name,
            'nis' => $nis,
            'email' => null,
            'password' => null,
            'role' => 'siswa',
            'is_active' => true,
            'activated_at' => now(),
        ]);

        return StudentProfile::query()->create([
            'user_id' => $user->getKey(),
            'nis' => $nis,
            'full_name' => $name,
            'school_class_id' => $schoolClass?->getKey(),
        ]);
    }

    private function createFeedback(
        StudentProfile $profile,
        string $category,
        string $subject,
        string $message,
    ): StudentFeedback {
        return $profile->feedback()->create([
            'category' => $category,
            'subject' => $subject,
            'message' => $message,
        ]);
    }
}

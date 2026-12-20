<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Feedback\Models\StudentFeedback;
use App\Modules\Students\Models\StudentProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class StudentFeedbackTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_sees_their_identity_and_empty_feedback_state(): void
    {
        [$student] = $this->student('Siswa Masukan Demo', '20030001');

        $this->actingAs($student)
            ->get(route('student.feedback.index'))
            ->assertOk()
            ->assertSee('Kritik & Saran')
            ->assertSee('Siswa Masukan Demo')
            ->assertSee('20030001')
            ->assertSee('Kritik')
            ->assertSee('Saran')
            ->assertSee('Kendala')
            ->assertSee('Lainnya')
            ->assertSee('Belum ada masukan yang dikirim.')
            ->assertDontSee('name="student_profile_id"', false);
    }

    public function test_student_can_submit_feedback_attached_to_the_authenticated_profile(): void
    {
        [$student, $profile] = $this->student('Siswa Pengirim', '20030002');
        $this->travelTo(Carbon::parse('2026-12-20 09:05:00', 'Asia/Jakarta'));

        $response = $this->actingAs($student)
            ->post(route('student.feedback.store'), [
                'category' => 'kendala',
                'subject' => 'Kendala jadwal',
                'message' => 'Jadwal kegiatan belum diperbarui.',
            ]);

        $response->assertRedirect(route('student.feedback.index'))
            ->assertSessionHas('status', 'Kritik & saran berhasil dikirim.');
        $this->assertDatabaseHas('student_feedback', [
            'student_profile_id' => $profile->getKey(),
            'category' => 'kendala',
            'subject' => 'Kendala jadwal',
            'message' => 'Jadwal kegiatan belum diperbarui.',
            'status' => 'new',
        ]);
        $feedback = $profile->feedback()->firstOrFail();
        $this->assertSame('2026-12-20 09:05:00', $feedback->created_at->copy()->setTimezone('Asia/Jakarta')->format('Y-m-d H:i:s'));
    }

    public function test_student_cannot_spoof_feedback_owner(): void
    {
        [$student] = $this->student('Siswa Pengirim', '20030003');
        [, $otherProfile] = $this->student('Siswa Lain', '20030004');

        $this->actingAs($student)
            ->from(route('student.feedback.index'))
            ->post(route('student.feedback.store'), [
                'category' => 'kritik',
                'subject' => 'Masukan uji',
                'message' => 'Identitas pemilik tidak boleh dipalsukan.',
                'student_profile_id' => $otherProfile->getKey(),
            ])
            ->assertRedirect(route('student.feedback.index'))
            ->assertSessionHasErrors('student_profile_id');

        $this->assertDatabaseCount('student_feedback', 0);
    }

    public function test_student_cannot_set_admin_feedback_status_or_internal_note(): void
    {
        [$student] = $this->student('Siswa Tidak Bisa Mengatur Status', '20030009');

        $this->actingAs($student)
            ->from(route('student.feedback.index'))
            ->post(route('student.feedback.store'), [
                'category' => 'saran',
                'subject' => 'Saran siswa',
                'message' => 'Isi masukan asli.',
                'status' => 'followed_up',
                'internal_note' => 'Catatan ini milik Admin.',
            ])
            ->assertRedirect(route('student.feedback.index'))
            ->assertSessionHasErrors(['status', 'internal_note']);

        $this->assertDatabaseCount('student_feedback', 0);
    }

    public function test_feedback_fields_and_category_are_validated(): void
    {
        [$student] = $this->student('Siswa Validasi', '20030005');
        $this->actingAs($student);

        $this->from(route('student.feedback.index'))
            ->post(route('student.feedback.store'), [])
            ->assertRedirect(route('student.feedback.index'))
            ->assertSessionHasErrors(['category', 'subject', 'message']);

        $this->from(route('student.feedback.index'))
            ->post(route('student.feedback.store'), [
                'category' => 'palsu',
                'subject' => str_repeat('a', 161),
                'message' => str_repeat('b', 10001),
            ])
            ->assertRedirect(route('student.feedback.index'))
            ->assertSessionHasErrors(['category', 'subject', 'message']);

        $this->assertDatabaseCount('student_feedback', 0);
    }

    public function test_student_feedback_history_only_contains_the_authenticated_students_records(): void
    {
        [$student, $profile] = $this->student('Siswa Pemilik', '20030006');
        [, $otherProfile] = $this->student('Siswa Lain', '20030007');
        $this->feedback($profile, 'Masukan milik sendiri');
        $this->feedback($otherProfile, 'Masukan milik siswa lain');

        $response = $this->actingAs($student)
            ->get(route('student.feedback.index'))
            ->assertOk()
            ->assertSee('Masukan milik sendiri')
            ->assertDontSee('Masukan milik siswa lain');

        $response->assertViewHas('feedbackItems', fn ($feedbackItems): bool => $feedbackItems->total() === 1
            && $feedbackItems->getCollection()->first()->student_profile_id === $profile->getKey());
    }

    public function test_student_feedback_content_is_escaped_in_the_history(): void
    {
        [$student, $profile] = $this->student('<script>alert(3)</script>', '20030008');
        $this->feedback($profile, '<script>alert(1)</script>', '<script>alert(2)</script>');

        $this->actingAs($student)
            ->get(route('student.feedback.index'))
            ->assertOk()
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertSee('&lt;script&gt;alert(2)&lt;/script&gt;', false)
            ->assertSee('&lt;script&gt;alert(3)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('<script>alert(2)</script>', false)
            ->assertDontSee('<script>alert(3)</script>', false);
    }

    public function test_guest_and_non_student_cannot_access_feedback(): void
    {
        $this->get(route('student.feedback.index'))->assertRedirect(route('login'));
        $this->post(route('student.feedback.store'), [])->assertRedirect(route('login'));

        foreach (['admin', 'wali_kelas'] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)
                ->get(route('student.feedback.index'))
                ->assertForbidden();
            $this->actingAs($user)
                ->post(route('student.feedback.store'), [])
                ->assertForbidden();
        }
    }

    private function student(string $name, string $nis): array
    {
        $student = User::factory()->create([
            'name' => $name,
            'role' => 'siswa',
        ]);
        $profile = StudentProfile::query()->create([
            'user_id' => $student->getKey(),
            'nis' => $nis,
            'full_name' => $name,
        ]);

        return [$student, $profile];
    }

    private function feedback(
        StudentProfile $profile,
        string $message,
        string $subject = 'Subjek uji',
    ): StudentFeedback {
        return $profile->feedback()->create([
            'category' => 'saran',
            'subject' => $subject,
            'message' => $message,
        ]);
    }
}

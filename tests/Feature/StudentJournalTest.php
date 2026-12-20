<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Companies\Models\Company;
use App\Modules\Journal\Models\StudentJournal;
use App\Modules\Journal\Policies\StudentJournalPolicy;
use App\Modules\Journal\Services\StudentJournalService;
use App\Modules\Placements\Models\StudentPlacement;
use App\Modules\Students\Models\AcademicYear;
use App\Modules\Students\Models\SchoolClass;
use App\Modules\Students\Models\StudentProfile;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class StudentJournalTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_can_create_edit_and_submit_journal(): void
    {
        [$student] = $this->student();
        Storage::fake('local');

        $response = $this->actingAs($student)->post(route('student.journals.store'), [
            'activity_date' => '2026-12-01',
            'title' => 'Membuat laporan',
            'description' => 'Menulis laporan PKL.',
            'competencies' => 'Dokumentasi',
            'photo' => UploadedFile::fake()->image('activity.jpg'),
        ]);
        $journal = StudentJournal::firstOrFail();

        $response->assertRedirect(route('student.journals.show', $journal));
        $this->assertSame(StudentJournal::STATUS_DRAFT, $journal->status);
        Storage::disk('local')->assertExists($journal->photo_path);

        $this->actingAs($student)
            ->put(route('student.journals.update', $journal), [
                'activity_date' => '2026-12-02',
                'title' => 'Laporan diperbarui',
                'description' => 'Deskripsi baru.',
            ])
            ->assertRedirect(route('student.journals.show', $journal));

        $this->actingAs($student)
            ->post(route('student.journals.submit', $journal))
            ->assertRedirect(route('student.journals.show', $journal));

        $this->assertSame(StudentJournal::STATUS_SUBMITTED, $journal->fresh()->status);
    }

    public function test_student_can_filter_own_journals_by_title_status_and_date(): void
    {
        [$student, $profile] = $this->student();
        $draft = $this->journal($profile, [
            'activity_date' => '2026-12-01',
            'title' => 'Mencatat persediaan',
        ]);
        $submitted = $this->journal($profile, [
            'activity_date' => '2026-12-02',
            'title' => 'Membuat laporan harian',
            'status' => StudentJournal::STATUS_SUBMITTED,
        ]);

        $this->actingAs($student)
            ->get(route('student.journals.index', [
                'view' => 'list',
                'q' => 'laporan',
                'status' => StudentJournal::STATUS_SUBMITTED,
                'date' => '2026-12-02',
            ]))
            ->assertOk()
            ->assertSee($submitted->title)
            ->assertDontSee($draft->title);
    }

    public function test_student_can_log_activity_for_a_noncurrent_date(): void
    {
        [$student, $profile] = $this->student();

        $this->actingAs($student)
            ->post(route('student.journals.store'), [
                'activity_date' => '2000-01-02',
                'title' => 'Catatan kegiatan lama',
                'description' => 'Tanggal kegiatan tidak dibatasi ke hari ini.',
            ])
            ->assertRedirect();

        $this->assertSame('2000-01-02', $profile->journals()->firstOrFail()->activity_date->format('Y-m-d'));
    }

    public function test_revision_required_journal_can_be_edited_and_resubmitted(): void
    {
        [$student, $profile] = $this->student();
        $journal = $this->journal($profile, ['status' => StudentJournal::STATUS_REVISION_REQUIRED]);

        $this->actingAs($student)
            ->put(route('student.journals.update', $journal), [
                'activity_date' => $journal->activity_date->format('Y-m-d'),
                'title' => 'Judul hasil revisi',
                'description' => 'Deskripsi hasil revisi.',
                '_intent' => 'submit',
            ])
            ->assertRedirect(route('student.journals.show', $journal));

        $this->assertSame(StudentJournal::STATUS_SUBMITTED, $journal->fresh()->status);
        $this->assertSame('Judul hasil revisi', $journal->fresh()->title);
    }

    public function test_resubmission_keeps_revision_notes_and_records_each_status_change(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-10 09:00:00', 'Asia/Jakarta'));
        [$student, $profile] = $this->student();
        $journal = $this->journal($profile);

        $this->actingAs($student)
            ->post(route('student.journals.submit', $journal))
            ->assertRedirect(route('student.journals.show', $journal));

        $firstSubmissionTime = $journal->fresh()->submitted_at->timestamp;
        $admin = User::factory()->create(['role' => 'admin']);
        $revisionNote = '<script>alert("x")</script>Tambahkan hasil pekerjaan yang lebih terukur.';

        $this->actingAs($admin)
            ->post(route('monitoring.journals.request-revision', $journal), ['note' => $revisionNote])
            ->assertRedirect(route('monitoring.journals.show', $journal));

        $this->actingAs($student)
            ->get(route('student.journals.show', $journal))
            ->assertOk()
            ->assertSee('Jurnal memerlukan revisi')
            ->assertSee('Memerlukan Revisi')
            ->assertSee('Catatan revisi')
            ->assertSee('Perbaiki Jurnal')
            ->assertSee('&lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt;', false)
            ->assertDontSee($revisionNote, false);

        $this->actingAs($student)
            ->get(route('student.journals.edit', $journal))
            ->assertOk()
            ->assertSee('Kirim Ulang')
            ->assertSee('&lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt;', false)
            ->assertDontSee($revisionNote, false);

        $this->travelTo(CarbonImmutable::parse('2026-12-11 13:30:00', 'Asia/Jakarta'));
        $this->actingAs($student)
            ->put(route('student.journals.update', $journal), [
                'activity_date' => $journal->activity_date->format('Y-m-d'),
                'title' => 'Judul hasil revisi',
                'description' => 'Deskripsi hasil revisi.',
                '_intent' => 'submit',
            ])
            ->assertRedirect(route('student.journals.show', $journal))
            ->assertSessionHas('status', 'Jurnal berhasil dikirim ulang.');

        $resubmitted = $journal->fresh();
        $histories = $resubmitted->statusHistories;
        $this->assertSame(StudentJournal::STATUS_SUBMITTED, $resubmitted->status);
        $this->assertSame('Judul hasil revisi', $resubmitted->title);
        $this->assertNotSame($firstSubmissionTime, $resubmitted->submitted_at->timestamp);
        $this->assertSame(
            [
                [StudentJournal::STATUS_DRAFT, StudentJournal::STATUS_SUBMITTED, null],
                [StudentJournal::STATUS_SUBMITTED, StudentJournal::STATUS_REVISION_REQUIRED, $revisionNote],
                [StudentJournal::STATUS_REVISION_REQUIRED, StudentJournal::STATUS_SUBMITTED, null],
            ],
            $histories
                ->map(fn ($history): array => [$history->from_status, $history->to_status, $history->note])
                ->all(),
        );
        $this->assertSame(
            CarbonImmutable::parse('2026-12-10 09:00:00', 'Asia/Jakarta')->timestamp,
            $histories->first()->acted_at->timestamp,
        );
        $this->assertSame(
            CarbonImmutable::parse('2026-12-11 13:30:00', 'Asia/Jakarta')->timestamp,
            $histories->last()->acted_at->timestamp,
        );

        $this->actingAs($student)
            ->get(route('student.journals.show', $journal))
            ->assertOk()
            ->assertSee('Judul hasil revisi')
            ->assertSee('&lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt;', false)
            ->assertDontSee($revisionNote, false);
    }

    public function test_monitoring_detail_shows_the_company_and_review_controls_for_submitted_journals(): void
    {
        [, $profile] = $this->student();
        $journal = $this->journal($profile, [
            'status' => StudentJournal::STATUS_SUBMITTED,
        ]);
        $journal->forceFill(['submitted_at' => '2026-12-10 09:00:00+07'])->save();
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('monitoring.journals.show', $journal))
            ->assertOk()
            ->assertSee('Perusahaan PKL')
            ->assertSee('Company')
            ->assertSee('Dikirim pada')
            ->assertSee('Setujui Jurnal')
            ->assertSee('Minta Revisi Jurnal');
    }

    public function test_student_cannot_edit_submitted_or_approved_journals(): void
    {
        [$student, $profile] = $this->student();
        $submitted = $this->journal($profile, ['status' => StudentJournal::STATUS_SUBMITTED]);
        $approved = $this->journal($profile, [
            'activity_date' => '2026-12-02',
            'status' => StudentJournal::STATUS_APPROVED,
        ]);

        foreach ([$submitted, $approved] as $journal) {
            $this->actingAs($student)
                ->get(route('student.journals.edit', $journal))
                ->assertForbidden();

            $this->actingAs($student)
                ->put(route('student.journals.update', $journal), [
                    'activity_date' => $journal->activity_date->format('Y-m-d'),
                    'title' => 'Perubahan tidak diizinkan',
                    'description' => 'Isi baru.',
                ])
                ->assertForbidden();
        }

        $this->assertNotSame('Perubahan tidak diizinkan', $submitted->fresh()->title);
        $this->assertNotSame('Perubahan tidak diizinkan', $approved->fresh()->title);
    }

    public function test_student_cannot_set_status_and_submit_ignores_status_payload(): void
    {
        [$student, $profile] = $this->student();

        $this->actingAs($student)
            ->post(route('student.journals.store'), [
                'activity_date' => '2026-12-01',
                'title' => 'Jurnal status aman',
                'description' => 'Status tidak berasal dari input siswa.',
                'status' => StudentJournal::STATUS_APPROVED,
            ])
            ->assertSessionHasErrors(['status' => 'Kolom ini tidak dapat dikirim.']);

        $this->assertDatabaseCount('student_journals', 0);

        $journal = $this->journal($profile);
        $this->actingAs($student)
            ->post(route('student.journals.submit', $journal), ['status' => StudentJournal::STATUS_APPROVED])
            ->assertRedirect(route('student.journals.show', $journal));

        $this->assertSame(StudentJournal::STATUS_SUBMITTED, $journal->fresh()->status);
    }

    public function test_duplicate_date_is_rejected_by_request_and_database_constraint(): void
    {
        [$student, $profile] = $this->student();
        $existing = $this->journal($profile);

        $this->actingAs($student)
            ->post(route('student.journals.store'), [
                'activity_date' => $existing->activity_date->format('Y-m-d'),
                'title' => 'Tanggal duplikat',
                'description' => 'Tidak boleh ada jurnal kedua pada tanggal yang sama.',
            ])
            ->assertSessionHasErrors('activity_date');

        try {
            app(StudentJournalService::class)->save($profile, [
                'activity_date' => $existing->activity_date->format('Y-m-d'),
                'title' => 'Melewati validasi request',
                'description' => 'Constraint database tetap harus berlaku.',
            ]);
            $this->fail('The database unique constraint should reject a second journal on the same date.');
        } catch (ValidationException $exception) {
            $this->assertSame(
                ['Satu jurnal untuk tanggal tersebut sudah tercatat.'],
                $exception->errors()['activity_date'],
            );
        }

        $this->assertDatabaseCount('student_journals', 1);
    }

    public function test_required_fields_and_invalid_photo_are_rejected(): void
    {
        [$student] = $this->student();
        Storage::fake('local');

        $this->actingAs($student)
            ->post(route('student.journals.store'), [
                'activity_date' => '2026-12-01',
                'photo' => UploadedFile::fake()->create('document.pdf', 20, 'application/pdf'),
            ])
            ->assertSessionHasErrors([
                'title' => 'Judul kegiatan wajib diisi.',
                'description' => 'Deskripsi kegiatan wajib diisi.',
                'photo' => 'Dokumentasi harus berupa gambar yang valid.',
            ]);

        $this->assertDatabaseCount('student_journals', 0);

        $this->actingAs($student)
            ->post(route('student.journals.store'), [
                'activity_date' => '2026-12-01',
                'title' => 'Foto terlalu besar',
                'description' => 'Upload yang melebihi batas ukuran harus ditolak.',
                'photo' => UploadedFile::fake()->image('large.jpg')->size(5121),
            ])
            ->assertSessionHasErrors(['photo' => 'Ukuran dokumentasi maksimal 5 MB.']);

        $this->assertDatabaseCount('student_journals', 0);
    }

    public function test_replacing_a_draft_photo_keeps_only_the_new_private_file(): void
    {
        [$student, $profile] = $this->student();
        Storage::fake('local');
        $oldPhotoPath = UploadedFile::fake()->image('old.jpg')->store('journals', 'local');
        $journal = $this->journal($profile, ['photo_path' => $oldPhotoPath]);

        $this->actingAs($student)
            ->put(route('student.journals.update', $journal), [
                'activity_date' => $journal->activity_date->format('Y-m-d'),
                'title' => $journal->title,
                'description' => $journal->description,
                'photo' => UploadedFile::fake()->image('new.jpg'),
            ])
            ->assertRedirect(route('student.journals.show', $journal));

        $newPhotoPath = $journal->fresh()->photo_path;
        $this->assertNotSame($oldPhotoPath, $newPhotoPath);
        Storage::disk('local')->assertMissing($oldPhotoPath);
        Storage::disk('local')->assertExists($newPhotoPath);
    }

    public function test_student_cannot_read_edit_submit_or_download_another_students_journal(): void
    {
        [$owner, $profile] = $this->student('Owner');
        [$otherStudent] = $this->student('Other');
        Storage::fake('local');
        $photoPath = UploadedFile::fake()->image('private.jpg')->store('journals', 'local');
        $journal = $this->journal($profile, ['photo_path' => $photoPath]);

        $this->actingAs($otherStudent)->get(route('student.journals.show', $journal))->assertNotFound();
        $this->actingAs($otherStudent)->get(route('student.journals.edit', $journal))->assertNotFound();
        $this->actingAs($otherStudent)->put(route('student.journals.update', $journal), [
            'activity_date' => '2026-12-01',
            'title' => 'Percobaan edit',
            'description' => 'Tidak boleh.',
        ])->assertNotFound();
        $this->actingAs($otherStudent)->post(route('student.journals.submit', $journal))->assertNotFound();
        $this->actingAs($otherStudent)->get(route('student.journals.photo', $journal))->assertNotFound();

        $this->actingAs($owner)->get(route('student.journals.photo', $journal))->assertOk();
    }

    public function test_admin_can_filter_monitoring_by_student_class_date_and_status(): void
    {
        [, $profile] = $this->student('Target Student');
        [, $otherProfile] = $this->student('Other Student');
        $targetClass = SchoolClass::create(['name' => 'XI RPL 1']);
        $otherClass = SchoolClass::create(['name' => 'XI RPL 2']);
        $profile->update(['school_class_id' => $targetClass->getKey()]);
        $otherProfile->update(['school_class_id' => $otherClass->getKey()]);
        $target = $this->journal($profile, [
            'activity_date' => '2026-12-03',
            'title' => 'Jurnal target',
            'status' => StudentJournal::STATUS_SUBMITTED,
        ]);
        $other = $this->journal($otherProfile, [
            'activity_date' => '2026-12-03',
            'title' => 'Jurnal lain',
            'status' => StudentJournal::STATUS_SUBMITTED,
        ]);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('monitoring.journals.index', [
                'student' => 'Target Student',
                'class_id' => $targetClass->getKey(),
                'date' => '2026-12-03',
                'status' => StudentJournal::STATUS_SUBMITTED,
            ]))
            ->assertOk()
            ->assertSee($target->title)
            ->assertDontSee($other->title);
    }

    public function test_admin_can_open_monitoring_detail_and_private_photo(): void
    {
        [, $profile] = $this->student();
        Storage::fake('local');
        $photoPath = UploadedFile::fake()->image('admin-view.jpg')->store('journals', 'local');
        $journal = $this->journal($profile, ['photo_path' => $photoPath]);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('monitoring.journals.show', $journal))
            ->assertOk()
            ->assertSee($journal->title);

        $this->actingAs($admin)
            ->get(route('monitoring.journals.photo', $journal))
            ->assertOk();
    }

    public function test_monitoring_filters_treat_sql_like_input_as_data(): void
    {
        [, $profile] = $this->student();
        $journal = $this->journal($profile, ['title' => 'Private journal']);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('monitoring.journals.index', [
                'student' => "' OR 1=1 --",
                'q' => "' OR 1=1 --",
            ]))
            ->assertOk()
            ->assertDontSee($journal->title);
    }

    public function test_wali_can_only_monitor_the_assigned_class_and_its_private_photos(): void
    {
        [, $profile] = $this->student('Assigned Student');
        [, $otherProfile] = $this->student('Outside Student');
        $wali = User::factory()->create(['role' => 'wali_kelas']);
        $assignedClass = SchoolClass::create(['name' => 'XI RPL 1', 'wali_user_id' => $wali->getKey()]);
        $outsideClass = SchoolClass::create(['name' => 'XI RPL 2']);
        $profile->update(['school_class_id' => $assignedClass->getKey()]);
        $otherProfile->update(['school_class_id' => $outsideClass->getKey()]);
        Storage::fake('local');
        $assignedPhoto = UploadedFile::fake()->image('assigned.jpg')->store('journals', 'local');
        $outsidePhoto = UploadedFile::fake()->image('outside.jpg')->store('journals', 'local');
        $assignedJournal = $this->journal($profile, [
            'title' => 'Jurnal kelas wali',
            'photo_path' => $assignedPhoto,
        ]);
        $outsideJournal = $this->journal($otherProfile, [
            'activity_date' => '2026-12-02',
            'title' => 'Jurnal kelas lain',
            'photo_path' => $outsidePhoto,
        ]);

        $this->actingAs($wali)
            ->get(route('monitoring.journals.index', ['class_id' => $outsideClass->getKey()]))
            ->assertOk()
            ->assertDontSee($assignedJournal->title)
            ->assertDontSee($outsideJournal->title);

        $this->actingAs($wali)
            ->get(route('monitoring.journals.index', ['class_id' => $assignedClass->getKey()]))
            ->assertOk()
            ->assertSee('Wali Kelas')
            ->assertSee('Siswa binaan')
            ->assertDontSee('Data master')
            ->assertSee($assignedJournal->title)
            ->assertDontSee($outsideJournal->title);
        $this->actingAs($wali)->get(route('monitoring.journals.show', $outsideJournal))->assertNotFound();
        $this->actingAs($wali)->get(route('monitoring.journals.photo', $outsideJournal))->assertNotFound();
        $this->actingAs($wali)->get(route('monitoring.journals.photo', $assignedJournal))->assertOk();
    }

    public function test_monitoring_is_restricted_to_admin_and_wali_with_an_assigned_class(): void
    {
        [$student] = $this->student();
        $waliWithoutClass = User::factory()->create(['role' => 'wali_kelas']);

        $this->actingAs($student)->get(route('monitoring.journals.index'))->assertForbidden();
        $this->actingAs($waliWithoutClass)->get(route('monitoring.journals.index'))->assertForbidden();
    }

    public function test_student_journal_list_renders_human_readable_status_options(): void
    {
        [$student] = $this->student();

        $this->actingAs($student)
            ->get(route('student.journals.index'))
            ->assertOk()
            ->assertSee('Draft')
            ->assertSee('Submitted')
            ->assertSee('Under review')
            ->assertSee('Revision required')
            ->assertSee('Approved');
    }

    public function test_calendar_defaults_to_current_month_and_shows_only_owned_month_markers_by_status(): void
    {
        $this->travelTo(CarbonImmutable::parse('2024-02-15 12:00:00', 'Asia/Jakarta'));
        [$student, $profile] = $this->student();
        $statusesByDate = [
            ['2024-02-01', StudentJournal::STATUS_DRAFT],
            ['2024-02-02', StudentJournal::STATUS_SUBMITTED],
            ['2024-02-03', StudentJournal::STATUS_UNDER_REVIEW],
            ['2024-02-04', StudentJournal::STATUS_REVISION_REQUIRED],
            ['2024-02-05', StudentJournal::STATUS_APPROVED],
        ];
        $monthTitles = [];

        foreach ($statusesByDate as [$date, $status]) {
            $title = 'Kegiatan '.$date;
            $monthTitles[] = $title;
            $this->journal($profile, [
                'activity_date' => $date,
                'title' => $title,
                'status' => $status,
            ]);
        }

        $this->journal($profile, [
            'activity_date' => '2024-01-31',
            'title' => 'Jurnal Januari',
        ]);
        $this->journal($profile, [
            'activity_date' => '2024-03-01',
            'title' => 'Jurnal Maret',
        ]);
        [, $otherProfile] = $this->student('Other Student');
        $this->journal($otherProfile, [
            'activity_date' => '2024-02-06',
            'title' => 'Jurnal siswa lain',
        ]);

        $response = $this->actingAs($student)
            ->get(route('student.journals.index'))
            ->assertOk()
            ->assertViewHas('viewMode', 'calendar')
            ->assertSee('Februari 2024')
            ->assertSee('Kamis 15 Februari 2024')
            ->assertSee('aria-current="date"', false)
            ->assertSee('aria-label="Tanggal 6 Februari 2024, tidak ada jurnal"', false)
            ->assertSee('aria-label="Tanggal 1 Februari 2024, 1 jurnal. Status: Draft (1)"', false)
            ->assertSee('aria-label="Tanggal 2 Februari 2024, 1 jurnal. Status: Submitted (1)"', false)
            ->assertSee('aria-label="Tanggal 3 Februari 2024, 1 jurnal. Status: Under review (1)"', false)
            ->assertSee('aria-label="Tanggal 4 Februari 2024, 1 jurnal. Status: Revision required (1)"', false)
            ->assertSee('aria-label="Tanggal 5 Februari 2024, 1 jurnal. Status: Approved (1)"', false)
            ->assertDontSee('Jurnal siswa lain')
            ->assertDontSee('Jurnal Januari')
            ->assertDontSee('Jurnal Maret');

        $response->assertViewHas(
            'calendarJournals',
            fn ($journals): bool => $journals->pluck('title')->all() === $monthTitles,
        );
    }

    public function test_calendar_selected_date_shows_only_that_dates_journals_and_prefills_create_form(): void
    {
        [$student, $profile] = $this->student();
        $selectedJournal = $this->journal($profile, [
            'activity_date' => '2024-02-09',
            'title' => 'Jurnal tanggal terpilih',
        ]);
        $otherJournal = $this->journal($profile, [
            'activity_date' => '2024-02-10',
            'title' => 'Jurnal tanggal lain',
        ]);

        $response = $this->actingAs($student)
            ->get(route('student.journals.index', [
                'month' => '2024-02',
                'selected_date' => '2024-02-09',
            ]))
            ->assertOk()
            ->assertSee($selectedJournal->title)
            ->assertDontSee($otherJournal->title)
            ->assertSee(route('student.journals.create', ['activity_date' => '2024-02-09']), false)
            ->assertSee('aria-current="date"', false);

        $response->assertViewHas(
            'selectedJournals',
            fn ($journals): bool => $journals->modelKeys() === [$selectedJournal->getKey()],
        );

        $this->actingAs($student)
            ->get(route('student.journals.create', ['activity_date' => '2024-02-09']))
            ->assertOk()
            ->assertSee('value="2024-02-09"', false);
    }

    public function test_calendar_handles_leap_year_and_month_navigation_across_year_boundaries(): void
    {
        [$student] = $this->student();

        $this->actingAs($student)
            ->get(route('student.journals.index', [
                'month' => '2024-02',
                'selected_date' => '2024-02-29',
            ]))
            ->assertOk()
            ->assertSee('Februari 2024')
            ->assertSee('aria-label="Tanggal 29 Februari 2024, tidak ada jurnal"', false)
            ->assertDontSee('Tanggal 30 Februari 2024')
            ->assertSee('month=2024-01', false)
            ->assertSee('month=2024-03', false);

        $this->actingAs($student)
            ->get(route('student.journals.index', [
                'month' => '2023-02',
                'selected_date' => '2023-02-28',
            ]))
            ->assertOk()
            ->assertSee('Februari 2023')
            ->assertDontSee('Tanggal 29 Februari 2023');

        $this->actingAs($student)
            ->get(route('student.journals.index', [
                'month' => '2024-01',
                'selected_date' => '2024-01-31',
            ]))
            ->assertOk()
            ->assertSee('month=2023-12', false)
            ->assertSee('selected_date=2023-12-31', false);

        $this->actingAs($student)
            ->get(route('student.journals.index', [
                'month' => '2024-12',
                'selected_date' => '2024-12-31',
            ]))
            ->assertOk()
            ->assertSee('month=2025-01', false)
            ->assertSee('selected_date=2025-01-31', false);
    }

    public function test_calendar_rejects_a_selected_date_outside_the_requested_month(): void
    {
        [$student] = $this->student();

        $this->actingAs($student)
            ->get(route('student.journals.index', [
                'month' => '2024-02',
                'selected_date' => '2024-03-01',
            ]))
            ->assertSessionHasErrors('selected_date');
    }

    public function test_calendar_shows_every_legacy_journal_for_a_date(): void
    {
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        DB::statement('DROP INDEX student_journals_student_profile_id_activity_date_unique');

        [$student, $profile] = $this->student();
        $submitted = $this->journal($profile, [
            'activity_date' => '2024-02-20',
            'title' => 'Jurnal legacy submitted',
            'status' => StudentJournal::STATUS_SUBMITTED,
        ]);
        $approved = $this->journal($profile, [
            'activity_date' => '2024-02-20',
            'title' => 'Jurnal legacy approved',
            'status' => StudentJournal::STATUS_APPROVED,
        ]);

        $this->actingAs($student)
            ->get(route('student.journals.index', [
                'month' => '2024-02',
                'selected_date' => '2024-02-20',
            ]))
            ->assertOk()
            ->assertSee('2 jurnal')
            ->assertSee('aria-label="Tanggal 20 Februari 2024, 2 jurnal. Status: Submitted (1), Approved (1)"', false)
            ->assertSee($submitted->title)
            ->assertSee($approved->title);
    }

    public function test_policy_matrix_enforces_student_ownership_status_and_homeroom_scope(): void
    {
        [$student, $studentProfile] = $this->student('Assigned Student');
        [$otherStudent, $otherProfile] = $this->student('Other Student');
        $admin = User::factory()->create(['role' => 'admin']);
        $wali = User::factory()->create(['role' => 'wali_kelas']);
        $assignedClass = SchoolClass::create(['name' => 'XI RPL 1', 'wali_user_id' => $wali->getKey()]);
        $outsideClass = SchoolClass::create(['name' => 'XI RPL 2']);
        $studentProfile->update(['school_class_id' => $assignedClass->getKey()]);
        $otherProfile->update(['school_class_id' => $outsideClass->getKey()]);
        $draft = $this->journal($studentProfile);
        $submitted = $this->journal($studentProfile, [
            'activity_date' => '2026-12-02',
            'status' => StudentJournal::STATUS_SUBMITTED,
        ]);
        $outsideJournal = $this->journal($otherProfile);

        $policy = app(StudentJournalPolicy::class);

        $this->assertTrue($policy->viewAny($student));
        $this->assertTrue($policy->create($student));
        $this->assertTrue(Gate::forUser($student)->allows('view', $draft));
        $this->assertTrue(Gate::forUser($student)->allows('update', $draft));
        $this->assertFalse(Gate::forUser($otherStudent)->allows('view', $draft));
        $this->assertFalse(Gate::forUser($student)->allows('update', $submitted));

        $this->assertTrue($policy->viewAny($admin));
        $this->assertTrue(Gate::forUser($admin)->allows('view', $outsideJournal));
        $this->assertTrue(Gate::forUser($admin)->allows('review', $outsideJournal));
        $this->assertFalse($policy->create($admin));

        $this->assertTrue($policy->viewAny($wali));
        $this->assertTrue(Gate::forUser($wali)->allows('view', $draft));
        $this->assertTrue(Gate::forUser($wali)->allows('review', $draft));
        $this->assertFalse(Gate::forUser($wali)->allows('view', $outsideJournal));
        $this->assertFalse(Gate::forUser($wali)->allows('review', $outsideJournal));
        $this->assertFalse($policy->create($wali));
        $this->assertFalse(Gate::forUser($student)->allows('review', $draft));
    }

    public function test_student_and_monitoring_details_escape_user_provided_journal_content(): void
    {
        [$student, $profile] = $this->student();
        $unsafe = '<script>alert(1)</script>';
        $journal = $this->journal($profile, [
            'title' => 'Judul '.$unsafe,
            'description' => 'Deskripsi '.$unsafe,
            'competencies' => 'Kompetensi '.$unsafe,
            'obstacles' => 'Kendala '.$unsafe,
        ]);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($student)
            ->get(route('student.journals.show', $journal))
            ->assertOk()
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee($unsafe, false);

        $this->actingAs($admin)
            ->get(route('monitoring.journals.show', $journal))
            ->assertOk()
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee($unsafe, false);
    }

    private function student(string $name = 'Student'): array
    {
        $user = User::factory()->create(['name' => $name, 'role' => 'siswa']);
        $profile = StudentProfile::create([
            'user_id' => $user->getKey(),
            'nis' => fake()->unique()->numerify('########'),
            'full_name' => $name,
        ]);
        $year = AcademicYear::create([
            'name' => fake()->unique()->numerify('2026/####'),
            'starts_on' => '2026-01-01',
            'ends_on' => '2027-12-31',
            'is_active' => true,
        ]);
        $company = Company::create([
            'code' => fake()->unique()->bothify('JNL-###'),
            'name' => 'Company',
        ]);
        StudentPlacement::create([
            'student_profile_id' => $profile->getKey(),
            'company_id' => $company->getKey(),
            'academic_year_id' => $year->getKey(),
            'starts_on' => '2026-01-01',
            'ends_on' => '2027-12-31',
            'status' => 'active',
        ]);

        return [$user, $profile];
    }

    private function journal(StudentProfile $profile, array $overrides = []): StudentJournal
    {
        $attributes = array_merge([
            'activity_date' => '2026-12-01',
            'title' => 'Kegiatan',
            'description' => 'Deskripsi kegiatan.',
        ], $overrides);
        $status = $attributes['status'] ?? null;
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

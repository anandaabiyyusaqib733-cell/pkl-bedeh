<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Auth\Models\AccountActivationToken;
use App\Modules\Companies\Models\Company;
use App\Modules\Placements\Models\StudentPlacement;
use App\Modules\Students\Models\AcademicYear;
use App\Modules\Students\Models\SchoolAdvisor;
use App\Modules\Students\Models\SchoolClass;
use App\Modules\Students\Models\StudentProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class AdminPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_pages_show_live_student_company_and_school_advisor_data(): void
    {
        $admin = $this->createAdmin();
        $year = AcademicYear::query()->create([
            'name' => '2026/2027',
            'starts_on' => '2026-08-01',
            'ends_on' => '2027-07-31',
            'is_active' => true,
        ]);
        $class = SchoolClass::query()->create([
            'name' => 'XII Bisnis Digital',
            'code' => 'XII-BD',
            'academic_year_id' => $year->id,
        ]);
        $companies = collect([
            ['PT. Daya Berkibar Jaya (TechAd)', 'techad'],
            ['PT Kals Corpora Indonesia', 'kals'],
            ['PT. Power Commerce Asia', 'power-commerce'],
        ])->map(fn (array $company): Company => Company::query()->create([
            'name' => $company[0],
            'code' => $company[1],
            'address' => 'Alamat resmi '.$company[1],
            'status' => 'active',
        ]));
        $advisors = collect(range(1, 10))->map(
            fn (int $number): SchoolAdvisor => SchoolAdvisor::query()->create(['full_name' => 'Guru Pembimbing '.$number]),
        );

        foreach (range(1, 35) as $number) {
            $nis = 'BD'.str_pad((string) $number, 4, '0', STR_PAD_LEFT);
            $name = $number === 1 ? 'Siswa <script>alert(1)</script>' : 'Siswa Bisnis Digital '.$number;
            [$student, $profile] = $this->createStudent($nis, $name, $class->id);
            $companyIndex = $number <= 18 ? 0 : ($number <= 27 ? 1 : 2);

            StudentPlacement::query()->create([
                'student_profile_id' => $profile->id,
                'company_id' => $companies[$companyIndex]->id,
                'academic_year_id' => $year->id,
                'school_advisor_id' => $advisors[($number - 1) % 10]->id,
                'starts_on' => '2027-01-05',
                'ends_on' => '2027-04-30',
                'status' => 'active',
            ]);
        }

        $dashboard = $this->actingAs($admin)->get('/admin');

        $dashboard->assertOk()
            ->assertSee('PKL BEDEH')
            ->assertDontSee('PKL Monitor')
            ->assertViewHas('studentCount', 35)
            ->assertViewHas('companyCount', 3)
            ->assertViewHas('schoolAdvisorCount', 10)
            ->assertViewHas('activePlacementCount', 35)
            ->assertViewHas('pendingAccountCount', 35)
            ->assertViewHas('accountsWithoutTokenCount', 35);

        $students = $this->get(route('students.index'));
        $students->assertOk()
            ->assertViewHas('profiles', fn ($profiles): bool => $profiles->total() === 35)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);

        $companyPage = $this->get(route('companies.index'));
        $companyPage->assertOk()->assertViewHas('companies', function ($results): bool {
            $counts = $results->getCollection()
                ->mapWithKeys(fn (Company $company): array => [$company->name => (int) $company->active_students_count])
                ->all();
            ksort($counts);

            $expected = [
                'PT. Daya Berkibar Jaya (TechAd)' => 18,
                'PT Kals Corpora Indonesia' => 9,
                'PT. Power Commerce Asia' => 8,
            ];
            ksort($expected);

            return $counts === $expected;
        });

        $advisorPage = $this->get(route('school-advisors.index'));
        $advisorPage->assertOk()
            ->assertViewHas('advisors', fn ($results): bool => $results->total() === 10
                && $results->getCollection()->sum('active_students_count') === 35);

        $this->get(route('companies.show', $companies[0]))
            ->assertOk()
            ->assertSee('Alamat resmi techad')
            ->assertViewHas('company', fn (Company $company): bool => $company->placements->count() === 18);

        $this->get(route('school-advisors.show', $advisors[0]))
            ->assertOk()
            ->assertViewHas('placements', fn ($placements): bool => $placements->count() === 4);
    }

    public function test_admin_can_open_placements_index(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->get(route('placements.index'))
            ->assertOk()
            ->assertSee('Penempatan siswa');
    }

    public function test_staff_account_list_excludes_student_accounts(): void
    {
        $admin = $this->createAdmin();
        User::factory()->create([
            'name' => 'Wali Kelas',
            'email' => 'wali@example.com',
            'role' => 'wali_kelas',
        ]);
        User::factory()->create([
            'name' => 'Siswa Aktivasi',
            'nis' => 'BD-5001',
            'email' => null,
            'password' => null,
            'role' => 'siswa',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.users.index'));

        $response->assertOk()
            ->assertViewHas('users', fn ($users): bool => $users->total() === 2)
            ->assertSeeText('2 akun staf')
            ->assertSee('Wali Kelas')
            ->assertSee('Administrator')
            ->assertDontSee('Siswa Aktivasi');
    }

    public function test_student_list_filters_by_search_company_and_activation_status(): void
    {
        $admin = $this->createAdmin();
        $year = AcademicYear::query()->create([
            'name' => '2026/2027',
            'starts_on' => '2026-08-01',
            'ends_on' => '2027-07-31',
            'is_active' => true,
        ]);
        $company = Company::query()->create(['name' => 'TechAd', 'code' => 'techad']);
        $otherCompany = Company::query()->create(['name' => 'Kals', 'code' => 'kals']);
        $advisor = SchoolAdvisor::query()->create(['full_name' => 'Guru Pembimbing BD']);
        $pending = $this->createStudent('BD-1001', 'Siswa Tertunda', null, '0000123456');
        $active = $this->createStudent('BD-1002', 'Siswa Aktif', null, '0000123457', true);
        $other = $this->createStudent('BD-1003', 'Siswa Perusahaan Lain', null, '0000123458');

        foreach ([[$pending, $company], [$active, $company], [$other, $otherCompany]] as [$studentData, $placementCompany]) {
            StudentPlacement::query()->create([
                'student_profile_id' => $studentData[1]->id,
                'company_id' => $placementCompany->id,
                'academic_year_id' => $year->id,
                'school_advisor_id' => $advisor->id,
                'starts_on' => '2027-01-05',
                'ends_on' => '2027-04-30',
                'status' => 'active',
            ]);
        }

        $this->actingAs($admin)
            ->get(route('students.index', [
                'search' => 'BD-1001',
                'company_id' => $company->id,
                'activation' => 'pending',
            ]))
            ->assertOk()
            ->assertViewHas('profiles', fn ($profiles): bool => $profiles->total() === 1)
            ->assertSee('0000123456');

        $this->get(route('students.index', ['activation' => 'active']))
            ->assertOk()
            ->assertViewHas('profiles', fn ($profiles): bool => $profiles->total() === 1)
            ->assertSee('BD-1002');
    }

    public function test_admin_can_issue_regenerate_and_revoke_private_activation_tokens(): void
    {
        $admin = $this->createAdmin();
        [$student] = $this->createStudent('BD-2001', 'Siswa Aktivasi');
        $logger = Log::spy();
        $activationPage = $this->actingAs($admin)->get(route('admin.activations.index'));

        $activationPage->assertOk()
            ->assertSee('Belum dibuat token')
            ->assertSee('Belum pernah dibuat');
        $this->assertDatabaseCount('account_activation_tokens', 0);

        $this->post(route('admin.activations.issue', $student))
            ->assertSessionHasErrors('confirm');
        $this->assertDatabaseCount('account_activation_tokens', 0);

        $firstResponse = $this->post(route('admin.activations.issue', $student), ['confirm' => '1']);
        $firstResponse->assertOk()
            ->assertViewIs('admin.activations.issued')
            ->assertSee('Tautan aktivasi');
        $this->assertSame('no-store, private', $firstResponse->headers->get('Cache-Control'));
        $this->assertSame('no-referrer', $firstResponse->headers->get('Referrer-Policy'));

        $firstToken = $this->tokenFromActivationUrl($firstResponse->viewData('activationUrl'));
        $firstRecord = AccountActivationToken::query()->where('user_id', $student->id)->firstOrFail();
        $this->assertSame(hash('sha256', $firstToken), $firstRecord->token_hash);
        $this->assertNotSame($firstToken, $firstRecord->token_hash);
        $firstResponse->assertSee($firstToken);

        $secondResponse = $this->post(route('admin.activations.issue', $student), ['confirm' => '1']);
        $secondResponse->assertOk();
        $secondToken = $this->tokenFromActivationUrl($secondResponse->viewData('activationUrl'));
        $secondRecord = AccountActivationToken::query()->where('user_id', $student->id)->latest('id')->firstOrFail();
        $this->assertNotSame($firstToken, $secondToken);
        $this->assertNotNull($firstRecord->fresh()->used_at);
        $this->assertSame(hash('sha256', $secondToken), $secondRecord->token_hash);

        $this->delete(route('admin.activations.revoke', $student), ['confirm' => '1'])
            ->assertRedirect();
        $this->assertNotNull($secondRecord->fresh()->used_at);
        $this->assertFalse($student->fresh()->is_active);

        $this->get(route('admin.activations.index'))
            ->assertOk()
            ->assertDontSee($firstToken)
            ->assertDontSee($secondToken);

        foreach (['debug', 'info', 'notice', 'warning', 'error', 'critical', 'alert', 'emergency', 'log'] as $level) {
            $logger->shouldNotHaveReceived($level);
        }
    }

    public function test_admin_bulk_activation_download_is_private_and_hashes_each_token(): void
    {
        $admin = $this->createAdmin();
        $this->createStudent('BD-3001', 'Siswa Bulk 1');
        $this->createStudent('BD-3002', 'Siswa Bulk 2');
        $this->createStudent('BD-3003', 'Siswa Aktif', null, null, true);

        $this->actingAs($admin)
            ->post(route('admin.activations.bulk'))
            ->assertSessionHasErrors('confirm');
        $this->assertDatabaseCount('account_activation_tokens', 0);

        $response = $this->post(route('admin.activations.bulk'), ['confirm' => '1']);

        $response->assertDownload('kode-aktivasi-siswa.csv');
        $this->assertSame('no-store, private', $response->headers->get('Cache-Control'));
        $this->assertDatabaseCount('account_activation_tokens', 2);

        foreach (AccountActivationToken::query()->get() as $activationToken) {
            $this->assertSame(64, strlen($activationToken->token_hash));
            $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $activationToken->token_hash);
        }
    }

    public function test_wali_kelas_and_student_cannot_manage_admin_activation_pages(): void
    {
        $wali = User::factory()->create([
            'name' => 'Wali Kelas',
            'role' => 'wali_kelas',
            'is_active' => true,
            'activated_at' => now(),
        ]);
        $student = User::factory()->create([
            'name' => 'Siswa',
            'nis' => 'BD-4001',
            'email' => null,
            'password' => null,
            'role' => 'siswa',
            'is_active' => false,
            'activated_at' => null,
        ]);

        $this->actingAs($wali)->get(route('admin.activations.index'))->assertForbidden();
        $this->actingAs($student)->get(route('admin.activations.index'))->assertForbidden();
    }

    /**
     * @return array{0: User, 1: StudentProfile}
     */
    private function createStudent(
        string $nis,
        string $name = 'Siswa Pengujian',
        ?int $classId = null,
        ?string $nisn = null,
        bool $activated = false,
    ): array {
        $student = User::factory()->create([
            'name' => $name,
            'nis' => $nis,
            'email' => null,
            'password' => $activated ? 'Valid1!Password' : null,
            'role' => 'siswa',
            'is_active' => $activated,
            'activated_at' => $activated ? now() : null,
        ]);
        $profile = StudentProfile::query()->create([
            'user_id' => $student->id,
            'nis' => $nis,
            'nisn' => $nisn ?? str_pad(substr(preg_replace('/\D/', '', $nis) ?: '1', -10), 10, '0', STR_PAD_LEFT),
            'full_name' => $name,
            'school_class_id' => $classId,
        ]);

        return [$student, $profile];
    }

    private function createAdmin(): User
    {
        return User::factory()->create([
            'name' => 'Administrator',
            'email' => 'admin@example.com',
            'role' => 'admin',
            'is_active' => true,
            'activated_at' => now(),
        ]);
    }

    private function tokenFromActivationUrl(string $activationUrl): string
    {
        return basename((string) parse_url($activationUrl, PHP_URL_PATH));
    }
}

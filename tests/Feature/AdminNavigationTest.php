<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class AdminNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_sidebar_uses_top_level_domain_navigation(): void
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertOk()
            ->assertSee('Dashboard')
            ->assertSee('Aktivitas PKL')
            ->assertSee('Laporan PKL')
            ->assertSee('Presensi')
            ->assertSee('Jurnal PKL')
            ->assertSee('Hasil Kritik & Saran')
            ->assertSee('Data Master')
            ->assertSee('Pengelolaan Akun')
            ->assertSee('Manajemen Akun');

        preg_match('/<nav\b[^>]*aria-label="Navigasi Administrator"[^>]*>(.*?)<\/nav>/s', $response->getContent(), $sidebar);

        $this->assertNotSame([], $sidebar);
        $this->assertStringNotContainsString('Koreksi presensi', $sidebar[1]);
        $this->assertStringNotContainsString('Aktivasi akun', $sidebar[1]);
    }

    public function test_admin_domain_routes_render_their_active_tab(): void
    {
        $this->actingAs($this->createAdmin());

        $this->assertActiveTab($this->get(route('monitoring.attendance.index')), route('monitoring.attendance.index'), 'Rekap Presensi');
        $this->assertActiveTab($this->get(route('monitoring.attendance.corrections.index')), route('monitoring.attendance.corrections.index'), 'Koreksi Presensi');
        $this->assertActiveTab($this->get(route('monitoring.journals.index')), route('monitoring.journals.index'), 'Monitoring Jurnal');
        $this->assertActiveTab($this->get(route('admin.feedback.index')), route('admin.feedback.index'), 'Hasil Kritik & Saran');
        $this->assertActiveTab($this->get(route('students.index')), route('students.index'), 'Siswa');
        $this->assertActiveTab($this->get(route('companies.index')), route('companies.index'), 'Perusahaan');
        $this->assertActiveTab($this->get(route('school-advisors.index')), route('school-advisors.index'), 'Guru Pembimbing');
        $this->assertActiveTab($this->get(route('classes.index')), route('classes.index'), 'Kelas');
        $this->assertActiveTab($this->get(route('placements.index')), route('placements.index'), 'Penempatan');
        $this->assertActiveTab($this->get(route('admin.activations.index')), route('admin.activations.index'), 'Aktivasi Akun');
        $this->assertActiveTab($this->get(route('admin.users.index')), route('admin.users.index'), 'Akun Staf');
        $this->assertActiveTab($this->get(route('admin.reports.index')), route('admin.reports.individual.index'), 'Laporan Individu');
        $this->assertActiveTab($this->get(route('admin.reports.individual.index')), route('admin.reports.individual.index'), 'Laporan Individu');
        $this->assertActiveTab($this->get(route('admin.reports.recap.index')), route('admin.reports.recap.index'), 'Rekapitulasi');
    }

    public function test_admin_report_tabs_preserve_shared_filters_and_wali_navigation_is_unchanged(): void
    {
        $this->actingAs($this->createAdmin());

        $query = ['q' => 'BD-7001', 'page' => '3'];
        $response = $this->get(route('admin.reports.recap.index', $query));

        $response->assertOk()
            ->assertSee(route('admin.reports.individual.index', ['q' => 'BD-7001']), false);

        $wali = User::factory()->create([
            'role' => 'wali_kelas',
            'is_active' => true,
            'activated_at' => now(),
        ]);

        $this->actingAs($wali)
            ->get(route('monitoring.attendance.index'))
            ->assertOk()
            ->assertSee('Monitoring presensi')
            ->assertSee('Koreksi presensi')
            ->assertDontSee('Rekap Presensi')
            ->assertDontSee('Navigasi Presensi');

        $this->get(route('monitoring.attendance.corrections.index'))
            ->assertOk()
            ->assertSee('Monitoring presensi')
            ->assertSee('Koreksi presensi')
            ->assertDontSee('Rekap Presensi')
            ->assertDontSee('Navigasi Presensi');
    }

    private function assertActiveTab(TestResponse $response, string $url, string $label): void
    {
        $response->assertOk()->assertSee($label);

        $this->assertMatchesRegularExpression('/<a href="'.preg_quote($url, '/').'"\s+aria-current="page"/', $response->getContent());
    }

    private function createAdmin(): User
    {
        return User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
            'activated_at' => now(),
        ]);
    }
}

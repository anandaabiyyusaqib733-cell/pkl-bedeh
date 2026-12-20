<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Students\Models\StudentProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentSidebarNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_attendance_route_opens_group_and_activates_only_attendance_submenu(): void
    {
        $student = $this->student();

        $response = $this->actingAs($student)
            ->get(route('student.attendance.index'))
            ->assertOk()
            ->assertSeeText('Presensi & Koreksi')
            ->assertSeeText('Presensi')
            ->assertSeeText('Permintaan Koreksi')
            ->assertSee('x-data="{ expanded: true }"', false);

        $html = $response->getContent();
        $this->assertSubmenuLinksAreNested($html, 'student-attendance-corrections', [
            route('student.attendance.index'),
            route('student.attendance.corrections.index'),
        ], true);
        $this->assertDirectSidebarLink($html, route('student.journals.index'), 'Jurnal', false);
        $this->assertChildIsActive($html, route('student.attendance.index'));
        $this->assertChildIsInactive($html, route('student.attendance.corrections.index'));
        $this->assertChildIsInactive($html, route('student.journals.index'));
    }

    public function test_correction_route_opens_group_and_activates_only_correction_submenu(): void
    {
        $student = $this->student();

        $response = $this->actingAs($student)
            ->get(route('student.attendance.corrections.index'))
            ->assertOk()
            ->assertSeeText('Presensi & Koreksi')
            ->assertSeeText('Presensi')
            ->assertSeeText('Permintaan Koreksi')
            ->assertSee('x-data="{ expanded: true }"', false);

        $html = $response->getContent();
        $this->assertSubmenuLinksAreNested($html, 'student-attendance-corrections', [
            route('student.attendance.index'),
            route('student.attendance.corrections.index'),
        ], true);
        $this->assertDirectSidebarLink($html, route('student.journals.index'), 'Jurnal', false);
        $this->assertChildIsActive($html, route('student.attendance.corrections.index'));
        $this->assertChildIsInactive($html, route('student.attendance.index'));
        $this->assertChildIsInactive($html, route('student.journals.index'));
    }

    public function test_journal_route_renders_a_direct_active_journal_link(): void
    {
        $student = $this->student();

        $response = $this->actingAs($student)
            ->get(route('student.journals.index'))
            ->assertOk()
            ->assertSeeText('Jurnal')
            ->assertDontSeeText('Jurnal & Koreksi');

        $html = $response->getContent();
        $this->assertDirectSidebarLink($html, route('student.journals.index'), 'Jurnal', true);
        $this->assertSubmenuLinksAreNested($html, 'student-attendance-corrections', [
            route('student.attendance.index'),
            route('student.attendance.corrections.index'),
        ], false);
        $this->assertChildIsActive($html, route('student.journals.index'));
        $this->assertChildIsInactive($html, route('student.attendance.index'));
        $this->assertChildIsInactive($html, route('student.attendance.corrections.index'));
    }

    public function test_groups_are_closed_elsewhere_and_remain_keyboard_operable(): void
    {
        $student = $this->student();

        $response = $this->actingAs($student)
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee('x-data="{ expanded: false }"', false)
            ->assertSee('@click="expanded = !expanded"', false)
            ->assertSee(':aria-expanded="expanded.toString()"', false)
            ->assertSee('aria-controls="student-attendance-corrections"', false)
            ->assertDontSee('student-journals-corrections', false)
            ->assertSee('type="button"', false)
            ->assertSeeText('Dashboard')
            ->assertSeeText('Profil saya')
            ->assertSeeText('Presensi & Koreksi')
            ->assertSeeText('Jurnal')
            ->assertDontSeeText('Jurnal & Koreksi')
            ->assertSeeText('Kritik & Saran');

        $html = $response->getContent();
        $this->assertSubmenuLinksAreNested($html, 'student-attendance-corrections', [
            route('student.attendance.index'),
            route('student.attendance.corrections.index'),
        ], false);
        $this->assertDirectSidebarLink($html, route('student.journals.index'), 'Jurnal', false);
    }

    private function assertDirectSidebarLink(string $html, string $url, string $label, bool $active): void
    {
        preg_match('/<nav\b[^>]*aria-label="Navigasi Siswa"[^>]*>(.*?)<\/nav>/s', $html, $sidebar);
        $this->assertNotSame([], $sidebar);

        $activeAttribute = $active ? ' aria-current="page"' : '';
        $linkPattern = '/<a href="'.preg_quote($url, '/').'"[^>]*'.$activeAttribute.'[^>]*>.*?<span>'.$label.'<\/span>.*?<\/a>/s';
        $this->assertMatchesRegularExpression($linkPattern, $sidebar[1]);
        $this->assertStringNotContainsString('student-journals-corrections', $sidebar[1]);
        $this->assertStringNotContainsString('Jurnal Kegiatan', $sidebar[1]);
    }

    /**
     * @param  list<string>  $expectedUrls
     */
    private function assertSubmenuLinksAreNested(
        string $html,
        string $submenuId,
        array $expectedUrls,
        bool $expanded,
    ): void {
        preg_match('/<nav\b[^>]*aria-label="Navigasi Siswa"[^>]*>(.*?)<\/nav>/s', $html, $sidebar);
        $this->assertNotSame([], $sidebar);

        $expandedState = $expanded ? 'true' : 'false';
        $submenuPattern = '/<div x-data="\{ expanded: '.$expandedState.' \}">\s*<button\b(?=[^>]*aria-controls="'.preg_quote($submenuId, '/').'")[^>]*>.*?<\/button>\s*<div id="'.preg_quote($submenuId, '/').'"[^>]*>(.*?)<\/div>\s*<\/div>/s';
        preg_match(
            $submenuPattern,
            $sidebar[1],
            $submenu,
        );
        $this->assertNotSame([], $submenu);

        preg_match_all('/<a href="([^"]*)"[^>]*>.*?<\/a>/s', $submenu[1], $childLinks);
        $this->assertSame($expectedUrls, $childLinks[1]);

        $sidebarOutsideGroup = str_replace($submenu[0], '', $sidebar[1]);
        foreach ($expectedUrls as $url) {
            $this->assertStringNotContainsString('href="'.$url.'"', $sidebarOutsideGroup);
        }
    }

    private function assertChildIsActive(string $html, string $url): void
    {
        $this->assertMatchesRegularExpression(
            '/<a href="'.preg_quote($url, '/').'"[^>]*aria-current="page"/',
            $html,
        );
    }

    private function assertChildIsInactive(string $html, string $url): void
    {
        $this->assertDoesNotMatchRegularExpression(
            '/<a href="'.preg_quote($url, '/').'"[^>]*aria-current="page"/',
            $html,
        );
    }

    private function student(): User
    {
        $student = User::factory()->create(['role' => 'siswa']);
        StudentProfile::create([
            'user_id' => $student->getKey(),
            'nis' => fake()->unique()->numerify('########'),
            'full_name' => $student->name,
        ]);

        return $student;
    }
}

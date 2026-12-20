<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Students\Models\AcademicYear;
use App\Modules\Students\Models\SchoolClass;
use App\Modules\Students\Services\ClassCodeGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class ClassCodeGenerationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        // RefreshDatabase menghapus isi database. Tolak jalan di database operasional.
        $database = $_ENV['DB_DATABASE'] ?? $_SERVER['DB_DATABASE'] ?? getenv('DB_DATABASE');
        if (! is_string($database) || ($database !== ':memory:' && ! str_contains(strtolower($database), 'test'))) {
            throw new RuntimeException('Test dihentikan: DB_DATABASE harus berisi "test" atau ":memory:" (atur di phpunit.xml). Nilai saat ini: '.var_export($database, true));
        }

        parent::setUp();

        $name = (string) DB::connection()->getDatabaseName();
        if ($name !== ':memory:' && ! str_contains(strtolower($name), 'test')) {
            throw new RuntimeException("Test dihentikan: koneksi aktif bukan database test ($name).");
        }
    }

    public function test_new_class_gets_generated_code(): void
    {
        $year = $this->year();

        $response = $this->actingAs($this->admin())->post(route('classes.store'), [
            'name' => 'XII Bisnis Digital',
            'academic_year_id' => $year,
        ]);

        $response->assertRedirect(route('classes.index'))->assertSessionHasNoErrors();
        $class = SchoolClass::query()->where('name', 'XII Bisnis Digital')->firstOrFail();
        $this->assertNotEmpty($class->code);
        $this->assertSame('XII-BD-2627', $class->code);
        $response->assertSessionHas('highlight', $class->id);
    }

    public function test_generated_code_is_unique_against_existing_codes(): void
    {
        $year = $this->year();
        $this->legacyClass('Kelas A', $year, 'XII-BD-2627');
        $this->legacyClass('Kelas B', $year, 'XII-BD-2627-2');

        $this->actingAs($this->admin())->post(route('classes.store'), [
            'name' => 'XII Business Development',
            'academic_year_id' => $year,
        ])->assertSessionHasNoErrors();

        $codes = SchoolClass::query()->pluck('code');
        $this->assertCount(3, $codes);
        $this->assertSame($codes->count(), $codes->unique()->count());
        $this->assertSame('XII-BD-2627-3', SchoolClass::query()->where('name', 'XII Business Development')->value('code'));
    }

    public function test_manual_code_from_request_is_ignored(): void
    {
        $year = $this->year();

        $this->actingAs($this->admin())->post(route('classes.store'), [
            'name' => 'XII Bisnis Digital',
            'academic_year_id' => $year,
            'code' => 'HACK-01',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('school_classes', ['code' => 'HACK-01']);
        $this->assertSame('XII-BD-2627', SchoolClass::query()->firstOrFail()->code);
    }

    public function test_editing_does_not_change_existing_code(): void
    {
        $year = $this->year();
        $admin = $this->admin();
        $this->actingAs($admin)->post(route('classes.store'), ['name' => 'XII Bisnis Digital', 'academic_year_id' => $year]);
        $class = SchoolClass::query()->firstOrFail();
        $original = $class->code;

        $this->actingAs($admin)->put(route('classes.update', $class), [
            'name' => 'XII Rekayasa Perangkat Lunak',
            'academic_year_id' => $year,
            'code' => 'HACK-02',
        ])->assertRedirect(route('classes.index'))->assertSessionHasNoErrors();

        $class->refresh();
        $this->assertSame('XII Rekayasa Perangkat Lunak', $class->name);
        $this->assertSame($original, $class->code);
    }

    public function test_changing_academic_year_does_not_regenerate_code(): void
    {
        $year = $this->year('2026/2027', 2026);
        $other = $this->year('2027/2028', 2027);
        $admin = $this->admin();
        $this->actingAs($admin)->post(route('classes.store'), ['name' => 'XII Bisnis Digital', 'academic_year_id' => $year]);
        $class = SchoolClass::query()->firstOrFail();

        $this->actingAs($admin)->put(route('classes.update', $class), ['name' => 'XII Bisnis Digital', 'academic_year_id' => $other])
            ->assertSessionHasNoErrors();

        $this->assertSame('XII-BD-2627', $class->refresh()->code);
        $this->assertSame($other, (int) $class->academic_year_id);
    }

    public function test_legacy_class_without_code_is_untouched_until_saved(): void
    {
        $year = $this->year();
        $legacy = $this->legacyClass('XII Bisnis Digital', $year, null);
        $coded = $this->legacyClass('XI Akuntansi', $year, 'KODE-LAMA');
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('classes.edit', $legacy))->assertOk();
        $this->actingAs($admin)->get(route('classes.index'))->assertOk();
        $this->assertNull(SchoolClass::query()->find($legacy->id)->code);

        $this->actingAs($admin)->put(route('classes.update', $legacy), ['name' => 'XII Bisnis Digital', 'academic_year_id' => $year])
            ->assertSessionHasNoErrors();

        $this->assertSame('XII-BD-2627', $legacy->refresh()->code);
        $this->assertSame('KODE-LAMA', $coded->refresh()->code);
    }

    public function test_homeroom_teacher_is_optional(): void
    {
        $year = $this->year();
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('classes.store'), ['name' => 'XII Bisnis Digital', 'academic_year_id' => $year, 'wali_user_id' => ''])
            ->assertSessionHasNoErrors();
        $this->assertNull(SchoolClass::query()->firstOrFail()->wali_user_id);

        $wali = $this->insertRow('users', ['role' => 'wali_kelas', 'is_active' => true]);
        $this->actingAs($admin)->post(route('classes.store'), ['name' => 'XI Akuntansi', 'academic_year_id' => $year, 'wali_user_id' => $wali])
            ->assertSessionHasNoErrors();
        $this->assertSame($wali, (int) SchoolClass::query()->where('name', 'XI Akuntansi')->value('wali_user_id'));
    }

    public function test_student_class_relation_is_not_changed_by_generator(): void
    {
        $year = $this->year();
        $class = $this->legacyClass('XII Bisnis Digital', $year, null);
        $studentUser = $this->insertRow('users', ['role' => 'siswa', 'is_active' => true]);
        $profile = $this->insertRow('student_profiles', ['user_id' => $studentUser, 'school_class_id' => $class->id]);

        $this->actingAs($this->admin())->put(route('classes.update', $class), ['name' => 'XII Bisnis Digital', 'academic_year_id' => $year])
            ->assertSessionHasNoErrors();

        $this->assertSame($class->id, (int) DB::table('student_profiles')->where('id', $profile)->value('school_class_id'));
    }

    public function test_collision_with_existing_code_gets_next_suffix(): void
    {
        $year = $this->year();
        $this->legacyClass('Kelas Lama', $year, 'XII-BD-2627');

        $this->actingAs($this->admin())->post(route('classes.store'), ['name' => 'XII Business Development', 'academic_year_id' => $year])
            ->assertSessionHasNoErrors();

        $this->assertSame('XII-BD-2627-2', SchoolClass::query()->where('name', 'XII Business Development')->value('code'));
    }

    public function test_database_level_collision_is_retried(): void
    {
        $year = $this->year();
        $this->legacyClass('Kelas Lama', $year, 'XII-BD-2627');

        // Simulasi race: pemeriksaan awal "lolos" padahal kode sudah dipakai, sehingga unique index yang menolak.
        $this->app->bind(ClassCodeGenerator::class, fn () => new class extends ClassCodeGenerator
        {
            private int $calls = 0;

            protected function isTaken(string $code): bool
            {
                return $this->calls++ === 0 ? false : parent::isTaken($code);
            }
        });

        $this->actingAs($this->admin())->post(route('classes.store'), ['name' => 'XII Business Development', 'academic_year_id' => $year])
            ->assertSessionHasNoErrors();

        $this->assertSame(2, SchoolClass::query()->count());
        $this->assertSame('XII-BD-2627-2', SchoolClass::query()->where('name', 'XII Business Development')->value('code'));
    }

    public function test_code_format(): void
    {
        $generator = app(ClassCodeGenerator::class);
        $year = AcademicYear::query()->findOrFail($this->year());

        $this->assertSame('XII-BD-2627', $generator->base('XII Bisnis Digital', $year));
        $this->assertSame('XII-TKJ1-2627', $generator->base('XII TKJ 1', $year));
        $this->assertSame('KLS-2627', $generator->base('---', $year));
    }

    // ------------------------------------------------------------------ helpers

    private function admin(): User
    {
        return User::query()->findOrFail($this->insertRow('users', [
            'role' => 'admin',
            'is_active' => true,
            'activated_at' => now(),
        ]));
    }

    private function year(string $name = '2026/2027', int $start = 2026): int
    {
        return $this->insertRow('academic_years', [
            'name' => $name,
            'starts_on' => $start.'-07-13',
            'ends_on' => ($start + 1).'-06-30',
        ]);
    }

    private function legacyClass(string $name, int $yearId, ?string $code): SchoolClass
    {
        return SchoolClass::query()->findOrFail($this->insertRow('school_classes', [
            'name' => $name,
            'academic_year_id' => $yearId,
            'code' => $code,
            'wali_user_id' => null,
        ]));
    }

    /** Menyisipkan baris langsung ke DB test; kolom wajib lain diisi otomatis berdasarkan skema. */
    private function insertRow(string $table, array $overrides = []): int
    {
        $columns = Schema::getColumns($table);
        $known = array_column($columns, 'name');
        $overrides = array_intersect_key($overrides, array_flip($known));
        $row = [];

        foreach ($columns as $column) {
            $name = $column['name'];
            if (array_key_exists($name, $overrides)) {
                $row[$name] = $overrides[$name];

                continue;
            }
            if ($column['auto_increment'] || $column['nullable'] || $column['default'] !== null) {
                continue;
            }
            $type = strtolower($column['type_name']);
            $row[$name] = match (true) {
                in_array($type, ['bool', 'boolean'], true) => true,
                in_array($type, ['json', 'jsonb'], true) => '{}',
                in_array($type, ['numeric', 'decimal', 'float', 'float4', 'float8', 'double'], true) => 0,
                str_contains($type, 'int') => 1,
                str_contains($type, 'time') => now()->toDateTimeString(),
                str_contains($type, 'date') => '2026-07-01',
                default => Str::lower(Str::random(12)),
            };
        }

        $id = (int) DB::table($table)->insertGetId($row);

        if ($table === 'users' && isset($row['role']) && Schema::hasTable('user_roles')) {
            DB::table('user_roles')->insert([
                'user_id' => $id,
                'role' => $row['role'],
            ]);
        }

        return $id;
    }
}

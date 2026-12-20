<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Companies\Models\Company;
use App\Modules\Companies\Services\CompanyCodeGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompanyCodeGenerationTest extends TestCase
{
    use RefreshDatabase;

    private const CODE_PATTERN = '/^SRC-[0-9A-F]{12}$/';

    private function admin(): User
    {
        return User::query()->create([
            'name' => 'Admin Uji',
            'email' => 'admin-uji@example.test',
            'password' => 'rahasia-uji-123',
            'role' => 'admin',
            'is_active' => true,
            'activated_at' => now(),
        ]);
    }

    private function payload(array $overrides = []): array
    {
        return array_merge(['name' => 'Perusahaan Uji', 'status' => 'active'], $overrides);
    }

    public function test_new_company_gets_automatic_code(): void
    {
        $this->actingAs($this->admin())
            ->post(route('companies.store'), $this->payload())
            ->assertRedirect(route('companies.index'));

        $company = Company::query()->firstOrFail();
        $this->assertMatchesRegularExpression(self::CODE_PATTERN, $company->code);
    }

    public function test_success_message_contains_generated_code(): void
    {
        $this->actingAs($this->admin())->post(route('companies.store'), $this->payload());

        $company = Company::query()->firstOrFail();
        $this->assertStringContainsString($company->code, session('status'));
    }

    public function test_user_supplied_code_is_ignored_on_create(): void
    {
        $this->actingAs($this->admin())
            ->post(route('companies.store'), $this->payload(['code' => 'KODE-MANUAL']))
            ->assertRedirect(route('companies.index'));

        $company = Company::query()->firstOrFail();
        $this->assertNotSame('KODE-MANUAL', $company->code);
        $this->assertMatchesRegularExpression(self::CODE_PATTERN, $company->code);
    }

    public function test_many_companies_get_unique_codes(): void
    {
        $admin = $this->admin();
        foreach (range(1, 30) as $i) {
            $this->actingAs($admin)->post(route('companies.store'), $this->payload(['name' => "Perusahaan $i"]));
        }

        $codes = Company::query()->pluck('code');
        $this->assertCount(30, $codes);
        $this->assertCount(30, $codes->unique());
    }

    public function test_generator_retries_when_code_collides(): void
    {
        Company::query()->create(['code' => 'SRC-AAAAAAAAAAAA', 'name' => 'Lama', 'status' => 'active']);

        $generator = new class extends CompanyCodeGenerator
        {
            public array $queue = ['SRC-AAAAAAAAAAAA', 'SRC-AAAAAAAAAAAA', 'SRC-BBBBBBBBBBBB'];

            protected function randomCode(): string
            {
                return array_shift($this->queue);
            }
        };

        $company = $generator->create(['name' => 'Baru', 'status' => 'active', 'code' => 'ABAIKAN']);

        $this->assertSame('SRC-BBBBBBBBBBBB', $company->code);
        $this->assertSame(2, Company::query()->count());
    }

    public function test_update_keeps_code_and_updates_information(): void
    {
        $company = Company::query()->create(['code' => 'SRC-0123456789AB', 'name' => 'Nama Lama', 'status' => 'active']);

        $this->actingAs($this->admin())
            ->put(route('companies.update', $company), $this->payload(['name' => 'Nama Baru', 'code' => 'DIUBAH-PAKSA']))
            ->assertRedirect(route('companies.show', $company));

        $company->refresh();
        $this->assertSame('SRC-0123456789AB', $company->code);
        $this->assertSame('Nama Baru', $company->name);
    }

    public function test_search_by_stored_code_still_works(): void
    {
        Company::query()->create(['code' => 'SRC-ACBE409B8272', 'name' => 'Perusahaan Cari Kode', 'status' => 'active']);
        Company::query()->create(['code' => 'SRC-111111111111', 'name' => 'Perusahaan Lain', 'status' => 'active']);

        $this->actingAs($this->admin())
            ->get(route('companies.index', ['search' => 'src-acbe409b8272']))
            ->assertOk()
            ->assertSee('Perusahaan Cari Kode')
            ->assertDontSee('Perusahaan Lain');
    }

    public function test_existing_companies_are_not_modified_by_creating_new_ones(): void
    {
        $existing = Company::query()->create(['code' => 'SRC-ACBE409B8272', 'name' => 'PT Lama', 'address' => 'Alamat lama', 'status' => 'active']);
        $admin = $this->admin();

        foreach (range(1, 5) as $i) {
            $this->actingAs($admin)->post(route('companies.store'), $this->payload(['name' => "Baru $i"]));
        }

        $existing->refresh();
        $this->assertSame('SRC-ACBE409B8272', $existing->code);
        $this->assertSame('PT Lama', $existing->name);
        $this->assertSame('Alamat lama', $existing->address);
        $this->assertSame(6, Company::query()->count());
    }

    public function test_form_does_not_offer_code_input_on_create_and_shows_readonly_code_on_edit(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->get(route('companies.create'))
            ->assertOk()
            ->assertDontSee('name="code"', false);

        $company = Company::query()->create(['code' => 'SRC-0123456789AB', 'name' => 'PT Edit', 'status' => 'active']);
        $this->actingAs($admin)->get(route('companies.edit', $company))
            ->assertOk()
            ->assertSee('SRC-0123456789AB')
            ->assertDontSee('name="code"', false);
    }
}

<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_the_homepage_displays_the_pkl_monitor_foundation(): void
    {
        $response = $this->get('/');

        $response
            ->assertOk()
            ->assertSee('PKL Monitor')
            ->assertSee('SMK Negeri 20 Jakarta');
    }

    public function test_the_application_uses_the_jakarta_timezone(): void
    {
        $this->assertSame('Asia/Jakarta', config('app.timezone'));
    }
}

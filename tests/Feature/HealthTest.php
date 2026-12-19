<?php

namespace Tests\Feature;

use Tests\TestCase;

class HealthTest extends TestCase
{
    public function test_it_reports_ok_when_installed(): void
    {
        config(['pulsar.installed' => true, 'pulsar.organisation_code' => 'CZ-BRNO-VUT']);

        $this->get('/health')
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertCookieMissing(config('session.cookie'))
            ->assertExactJsonStructure(['version', 'organisation_code', 'last_update', 'status'])
            ->assertJson([
                'version' => trim((string) file_get_contents(base_path('version.txt'))),
                'organisation_code' => 'CZ-BRNO-VUT',
                'status' => 'ok',
            ]);
    }

    public function test_it_reports_not_installed(): void
    {
        config(['pulsar.installed' => false]);

        $this->get('/health')
            ->assertServiceUnavailable()
            ->assertJson(['status' => 'not_installed']);
    }

    public function test_it_reports_an_error_without_details_when_the_database_is_down(): void
    {
        config([
            'pulsar.installed' => true,
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => '/nonexistent/pulsar.sqlite',
        ]);

        $this->get('/health')
            ->assertServiceUnavailable()
            ->assertJson(['status' => 'error'])
            ->assertDontSee('nonexistent');
    }
}

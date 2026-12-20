<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SetupAccessTest extends TestCase
{
    public function test_setup_is_open_until_installed(): void
    {
        config(['pulsar.installed' => false]);
        Http::fake(['accounts.esn.org/*' => Http::response('<title>Just a moment...</title>', 403)]);

        // ESN Accounts unreachable: the bundled list is used and the wizard says why.
        $this->get('/setup')
            ->assertOk()
            ->assertSee('Set up Pulsar')
            ->assertSee('Database')
            ->assertSee('Cloudflare challenge');
    }

    public function test_setup_is_gone_once_installed(): void
    {
        config(['pulsar.installed' => true]);

        $this->get('/setup')->assertNotFound();
    }

    public function test_admin_redirects_to_setup_until_installed(): void
    {
        config(['pulsar.installed' => false]);

        $this->get('/admin/login')->assertRedirect('/setup');
    }
}

<?php

namespace Tests\Feature;

use Tests\TestCase;

class SetupAccessTest extends TestCase
{
    public function test_setup_is_open_until_installed(): void
    {
        config(['pulsar.installed' => false]);

        $this->get('/setup')
            ->assertOk()
            ->assertSee('Set up Pulsar')
            ->assertSee('Database');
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

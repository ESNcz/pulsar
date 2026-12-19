<?php

namespace Tests\Feature;

use Tests\TestCase;

class AdminPasswordCommandTest extends TestCase
{
    public function test_it_prints_a_single_quoted_bcrypt_hash(): void
    {
        $this->artisan('pulsar:admin-password')
            ->expectsQuestion('New admin password', 'correct-horse-battery')
            ->expectsQuestion('Repeat the password', 'correct-horse-battery')
            ->expectsOutputToContain("ADMIN_PASSWORD_HASH='\$2y\$")
            ->assertSuccessful();
    }

    public function test_it_rejects_a_short_password(): void
    {
        $this->artisan('pulsar:admin-password')
            ->expectsQuestion('New admin password', 'short')
            ->assertFailed();
    }
}

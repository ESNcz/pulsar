<?php

namespace Tests\Feature;

use App\Auth\EnvAdmin;
use App\Filament\Auth\Login;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class AdminLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'pulsar.admin.username' => 'admin',
            'pulsar.admin.password_hash' => Hash::make('correct-horse-battery'),
        ]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');

        $this->get('/admin/login')
            ->assertOk()
            ->assertSee('Username')
            ->assertDontSee('Remember me');
    }

    public function test_admin_can_log_in_with_env_credentials(): void
    {
        Livewire::test(Login::class)
            ->fillForm(['username' => 'admin', 'password' => 'correct-horse-battery'])
            ->call('authenticate')
            ->assertHasNoFormErrors()
            ->assertRedirect('/admin');

        $user = Auth::guard('pulsar')->user();

        $this->assertInstanceOf(EnvAdmin::class, $user);
        $this->assertSame('admin', $user->getAuthIdentifier());
    }

    public function test_logged_in_admin_sees_the_dashboard(): void
    {
        $this->actingAs(new EnvAdmin('admin', Hash::make('correct-horse-battery')), 'pulsar')
            ->get('/admin')
            ->assertOk()
            ->assertSee('data:image/svg+xml;base64,', escape: false)
            ->assertDontSee('ui-avatars.com');
    }

    public function test_wrong_password_is_rejected(): void
    {
        Livewire::test(Login::class)
            ->fillForm(['username' => 'admin', 'password' => 'wrong-password'])
            ->call('authenticate')
            ->assertHasFormErrors(['username']);

        $this->assertGuest('pulsar');
    }

    public function test_nobody_can_log_in_when_admin_is_not_configured(): void
    {
        config(['pulsar.admin.username' => null, 'pulsar.admin.password_hash' => null]);

        Livewire::test(Login::class)
            ->fillForm(['username' => '', 'password' => 'anything'])
            ->call('authenticate')
            ->assertHasFormErrors(['username']);

        $this->assertGuest('pulsar');
    }
}

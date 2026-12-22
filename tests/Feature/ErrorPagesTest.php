<?php

namespace Tests\Feature;

use App\Support\SiteSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Mockery\MockInterface;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_missing_page_shows_the_404_page_inside_the_site_frame(): void
    {
        $this->withoutVite();

        $this->get('/does-not-exist')
            ->assertNotFound()
            ->assertSee(['Page not found', 'Go to the homepage', 'Erasmus Student Network'])
            ->assertSee('<meta name="robots" content="noindex">', false)
            ->assertSee('data-site-header', false);
    }

    public function test_every_client_error_uses_the_one_4xx_page(): void
    {
        $this->withoutVite();
        Route::get('/session/expired/now', fn () => abort(419));

        $this->get('/session/expired/now')->assertStatus(419)->assertSee(['Page expired', 'Error 419'])->assertSee('data-site-header', false);
    }

    public function test_a_404_still_renders_when_the_database_is_down(): void
    {
        $this->withoutVite();
        config(['app.name' => 'ESN Czech Republic']);
        $this->mock(SiteSettings::class, fn (MockInterface $settings) => $settings->shouldReceive('get')->andThrow(new RuntimeException('Database is down')));

        $this->get('/does-not-exist')->assertNotFound()->assertSee(['Page not found', 'ESN Czech Republic', 'ESN International']);
    }

    public function test_the_500_page_renders_without_a_database(): void
    {
        config(['app.name' => 'ESN Czech Republic']);
        $this->mock(SiteSettings::class, fn (MockInterface $settings) => $settings->shouldReceive('get')->andThrow(new RuntimeException('Database is down')));

        $html = view('errors.5xx', ['exception' => new HttpException(500)])->render();

        $this->assertStringContainsString('Something went wrong', $html);
        $this->assertStringContainsString('ESN Czech Republic', $html);
        $this->assertStringNotContainsString('build/assets', $html);
    }
}

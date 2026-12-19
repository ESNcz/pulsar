<?php

namespace Tests\Unit;

use App\Setup\ApplicationKey;
use PHPUnit\Framework\TestCase;

class ApplicationKeyTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dir = sys_get_temp_dir().'/pulsar-key-'.bin2hex(random_bytes(4));
        mkdir($this->dir);
        file_put_contents("{$this->dir}/.env.example", "# template\n");
    }

    protected function tearDown(): void
    {
        foreach (["{$this->dir}/.env", "{$this->dir}/.env.example"] as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }
        rmdir($this->dir);

        parent::tearDown();
    }

    public function test_a_fresh_site_gets_env_from_the_template_with_a_key(): void
    {
        $key = ApplicationKey::ensure(null, false, "{$this->dir}/.env", "{$this->dir}/.env.example");

        $this->assertNotNull($key);
        $this->assertStringStartsWith('base64:', $key);
        $this->assertSame(32, strlen((string) base64_decode(substr($key, 7))));
        $this->assertStringContainsString("APP_KEY='{$key}'", (string) file_get_contents("{$this->dir}/.env"));
        $this->assertStringContainsString('# template', (string) file_get_contents("{$this->dir}/.env"));
    }

    public function test_an_existing_key_or_an_installed_site_is_left_alone(): void
    {
        $this->assertNull(ApplicationKey::ensure('base64:existing', false, "{$this->dir}/.env", "{$this->dir}/.env.example"));
        $this->assertNull(ApplicationKey::ensure(null, true, "{$this->dir}/.env", "{$this->dir}/.env.example"));
        $this->assertFileDoesNotExist("{$this->dir}/.env");
    }
}

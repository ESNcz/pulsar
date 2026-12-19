<?php

namespace Tests\Unit;

use App\Support\EnvFile;
use Dotenv\Dotenv;
use PHPUnit\Framework\TestCase;

class EnvFileTest extends TestCase
{
    private string $path;

    protected function setUp(): void
    {
        parent::setUp();

        $this->path = tempnam(sys_get_temp_dir(), 'env');
        file_put_contents($this->path, "APP_NAME=Pulsar\n# keep me\nDB_PASSWORD=old\n");
    }

    protected function tearDown(): void
    {
        @unlink($this->path);

        parent::tearDown();
    }

    public function test_it_replaces_existing_keys_appends_new_ones_and_keeps_other_lines(): void
    {
        (new EnvFile($this->path))->set(['DB_PASSWORD' => 'new', 'APP_INSTALLED' => true]);

        $this->assertSame(
            "APP_NAME=Pulsar\n# keep me\nDB_PASSWORD=new\nAPP_INSTALLED=true\n",
            file_get_contents($this->path),
        );
    }

    public function test_values_are_read_back_exactly(): void
    {
        $values = [
            'HASH' => '$2y$12$abcdefghijklmnopqrstuuJ8m0Qz5pVbF3nX1h2c3d4e5f6g7h8',
            'QUOTE' => "it's \"quoted\" \\ and \$x",
            'SPACES' => 'p@ss w0rd #1',
            'EMPTY' => '',
        ];

        (new EnvFile($this->path))->set($values);

        $parsed = Dotenv::parse((string) file_get_contents($this->path));

        foreach ($values as $key => $value) {
            $this->assertSame($value, $parsed[$key], $key);
        }
    }
}

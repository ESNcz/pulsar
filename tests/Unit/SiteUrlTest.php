<?php

namespace Tests\Unit;

use App\Setup\Installer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class SiteUrlTest extends TestCase
{
    /**
     * @return array<string, array{string, bool}>
     */
    public static function urls(): array
    {
        return [
            'https' => ['https://example.org', true],
            'subfolder' => ['https://example.org/pulsar', true],
            'local' => ['http://127.0.0.1:8000', true],
            'no scheme' => ['example.org', false],
            'ftp' => ['ftp://example.org', false],
            'javascript' => ['javascript:alert(1)', false],
        ];
    }

    #[DataProvider('urls')]
    public function test_site_url_validation(string $url, bool $valid): void
    {
        $this->assertSame($valid, Installer::isValidSiteUrl($url));
    }
}

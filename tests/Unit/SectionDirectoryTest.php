<?php

namespace Tests\Unit;

use App\Setup\SectionDirectory;
use PHPUnit\Framework\TestCase;

class SectionDirectoryTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dir = sys_get_temp_dir().'/pulsar-sections-'.uniqid();
        mkdir($this->dir);

        file_put_contents($this->dir.'/countries.json', json_encode([
            ['code' => 'CZ', 'cc' => 'CZ', 'country' => 'Czech Republic', 'label' => 'ESN Czech Republic', 'state' => 'active'],
            ['code' => 'AT', 'cc' => 'AT', 'country' => 'Austria', 'label' => 'ESN Austria', 'state' => 'active'],
            ['code' => 'RU', 'cc' => 'RU', 'country' => 'Russia', 'label' => 'ESN Russia', 'state' => 'expelled'],
        ]));

        file_put_contents($this->dir.'/sections.json', json_encode([
            ['code' => 'CZ-BRNO-VUT', 'label' => 'ESN VUT Brno', 'cc' => 'CZ', 'state' => 'active'],
            ['code' => 'CZ-OLD-ESN', 'label' => 'ESN Old', 'cc' => 'CZ', 'state' => 'expelled'],
            ['code' => 'AT-GONE-ESN', 'label' => 'ESN Gone', 'cc' => 'AT', 'state' => 'withdrew'],
        ]));
    }

    protected function tearDown(): void
    {
        array_map(unlink(...), glob($this->dir.'/*') ?: []);
        rmdir($this->dir);

        parent::tearDown();
    }

    public function test_only_active_sections_and_their_countries_are_offered(): void
    {
        $directory = new SectionDirectory($this->dir);

        $this->assertSame(['CZ' => 'Czech Republic'], $directory->countries());
        $this->assertSame(['CZ-BRNO-VUT' => 'ESN VUT Brno (CZ-BRNO-VUT)'], $directory->sectionsIn('cz'));
        $this->assertSame('ESN VUT Brno', $directory->label('CZ-BRNO-VUT'));
        $this->assertNull($directory->label('CZ-OLD-ESN'));
    }

    public function test_only_active_national_organisations_are_offered(): void
    {
        $directory = new SectionDirectory($this->dir);

        $this->assertSame(
            ['AT' => 'ESN Austria (AT)', 'CZ' => 'ESN Czech Republic (CZ)'],
            $directory->nationalOrganisations(),
        );
        $this->assertSame('ESN Czech Republic', $directory->label('CZ'));
        $this->assertNull($directory->label('RU'));
    }

    public function test_missing_files_mean_manual_entry(): void
    {
        $this->assertTrue((new SectionDirectory($this->dir.'/missing'))->isEmpty());
    }

    public function test_bundled_data_is_valid(): void
    {
        $directory = new SectionDirectory(dirname(__DIR__, 2).'/resources/data');

        $this->assertFalse($directory->isEmpty());
        $this->assertArrayHasKey('CZ', $directory->countries());
    }
}

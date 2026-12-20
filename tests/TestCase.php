<?php

namespace Tests;

use App\Support\Esn\EsnAccounts;
use App\Support\Esn\EsnData;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

abstract class TestCase extends BaseTestCase
{
    /** Where the tests keep the ESN Accounts copy (never the site's own storage). */
    protected string $esnPath;

    protected function setUp(): void
    {
        parent::setUp();

        // Tests never reach the network (ESN Accounts, GitHub …): every request needs an Http::fake().
        Http::preventStrayRequests();

        Storage::fake('public');
        $this->esnPath = storage_path('framework/testing/esn-'.getmypid());
        File::deleteDirectory($this->esnPath);
        $this->app->singleton(EsnData::class, fn (): EsnData => new EsnData(new EsnAccounts, $this->esnPath));
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->esnPath);

        parent::tearDown();
    }
}

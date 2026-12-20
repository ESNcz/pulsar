<?php

namespace App\Console\Commands;

use App\Support\HealthCheck;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('pulsar:health')]
#[Description('Print the site health as JSON (same as GET /health); exits with 1 unless the status is ok')]
class HealthCommand extends Command
{
    public function handle(): int
    {
        $health = HealthCheck::run();

        $this->line((string) json_encode($health, JSON_UNESCAPED_SLASHES));

        return $health['status'] === 'ok' ? self::SUCCESS : self::FAILURE;
    }
}

<?php

namespace App\Console\Commands;

use App\Support\ReleaseInfo;
use App\Updates\UpdateChecker;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use RuntimeException;

#[Signature('pulsar:update-check')]
#[Description('Check GitHub for a newer Pulsar release (runs daily from the scheduler)')]
class UpdateCheckCommand extends Command
{
    public function handle(UpdateChecker $checker): int
    {
        try {
            $newer = $checker->check();
        } catch (RuntimeException $exception) {
            $this->components->error('Update check failed: '.$exception->getMessage());

            return self::FAILURE;
        }

        $installed = ReleaseInfo::current()->version() ?? 'unknown';

        if ($newer === null) {
            $this->components->info("Pulsar {$installed} is up to date.");

            return self::SUCCESS;
        }

        $this->components->info("Pulsar {$newer->version} is available (installed: {$installed}). Update in Settings → Updates or with `php artisan pulsar:update`.");

        return self::SUCCESS;
    }
}

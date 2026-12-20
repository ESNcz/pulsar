<?php

namespace App\Console\Commands;

use App\Support\ReleaseInfo;
use App\Updates\DatabaseBackup;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('pulsar:backup')]
#[Description('Back up the database to storage/app/private/backups (the updater does this before every update)')]
class BackupCommand extends Command
{
    public function handle(DatabaseBackup $backup): int
    {
        $version = ReleaseInfo::current()->version();
        $path = DatabaseBackup::newPath($version);
        $rows = $backup->dump($path, $version);

        $this->components->info("Saved {$rows} rows to {$path}");

        return self::SUCCESS;
    }
}

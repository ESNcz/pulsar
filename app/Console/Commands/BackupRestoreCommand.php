<?php

namespace App\Console\Commands;

use App\Updates\DatabaseBackup;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;

#[Signature('pulsar:backup-restore
    {file : Backup file (*.jsonl.gz) made by `pulsar:backup` or the updater}
    {--force : Do not ask for confirmation}')]
#[Description('Replace the whole database with a backup: rebuilds the tables (migrate:fresh), then loads the rows')]
class BackupRestoreCommand extends Command
{
    public function handle(DatabaseBackup $backup): int
    {
        $file = (string) $this->argument('file');

        if (! is_file($file)) {
            $this->components->error("{$file} not found.");

            return self::FAILURE;
        }

        if (! $this->option('force') && ! $this->confirm('This deletes all current data and restores the backup. Continue?')) {
            return self::SUCCESS;
        }

        if (Artisan::call('migrate:fresh', ['--force' => true]) !== 0) {
            $this->components->error('migrate:fresh failed: '.trim(Artisan::output()));

            return self::FAILURE;
        }

        $rows = $backup->restore($file);

        $this->components->info("Restored {$rows} rows from {$file}");

        return self::SUCCESS;
    }
}

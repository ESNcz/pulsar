<?php

namespace App\Console\Commands;

use App\Setup\Installer;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

use function Laravel\Prompts\password;

#[Signature('pulsar:admin-password')]
#[Description('Hash a new admin password and print the ADMIN_PASSWORD_HASH line for .env')]
class AdminPasswordCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $password = password(
            label: 'New admin password',
            required: true,
            validate: fn (string $value): ?string => mb_strlen($value) < Installer::MIN_PASSWORD_LENGTH
                ? 'The password must be at least '.Installer::MIN_PASSWORD_LENGTH.' characters.'
                : null,
        );

        password(
            label: 'Repeat the password',
            required: true,
            validate: fn (string $value): ?string => hash_equals($password, $value) ? null : 'The passwords do not match.',
        );

        $this->newLine();
        $this->line('Put this line into .env (keep the single quotes – the hash contains "$"):');
        $this->newLine();
        $this->line("ADMIN_PASSWORD_HASH='".Hash::make($password)."'");
        $this->newLine();
        $this->line('Then run `php artisan config:clear` if the config is cached.');

        return self::SUCCESS;
    }
}

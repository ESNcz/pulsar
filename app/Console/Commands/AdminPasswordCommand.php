<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

use function Laravel\Prompts\password;

#[Signature('pulsar:admin-password')]
#[Description('Hash a new admin password and print the ADMIN_PASSWORD_HASH line for .env')]
class AdminPasswordCommand extends Command
{
    private const int MIN_LENGTH = 12;

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $password = password(
            label: 'New admin password',
            required: true,
            validate: fn (string $value): ?string => mb_strlen($value) < self::MIN_LENGTH
                ? 'The password must be at least '.self::MIN_LENGTH.' characters.'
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

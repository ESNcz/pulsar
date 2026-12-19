<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

use function Laravel\Prompts\password;

#[Signature('pulsar:admin-password {--generate : Generate a random password instead of asking}')]
#[Description('Hash a new admin password and print the ADMIN_PASSWORD_HASH line for .env')]
class AdminPasswordCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        if ($this->option('generate')) {
            $password = Str::password(24, symbols: false);

            $this->newLine();
            $this->line("New admin password: {$password}");
            $this->line('Save it now – only the hash below is stored.');
        } else {
            $password = password(
                label: 'New admin password',
                required: true,
            );

            password(
                label: 'Repeat the password',
                required: true,
                validate: fn (string $value): ?string => hash_equals($password, $value) ? null : 'The passwords do not match.',
            );
        }

        $this->newLine();
        $this->line('Put this line into .env (keep the single quotes – the hash contains "$"):');
        $this->newLine();
        $this->line("ADMIN_PASSWORD_HASH='".Hash::make($password)."'");
        $this->newLine();
        $this->line('Then run `php artisan config:clear` if the config is cached.');

        return self::SUCCESS;
    }
}

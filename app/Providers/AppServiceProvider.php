<?php

namespace App\Providers;

use App\Auth\EnvUserProvider;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Auth::provider('env-admin', fn (Application $app): EnvUserProvider => new EnvUserProvider(
            hasher: $app->make('hash'),
            username: $this->stringConfig('pulsar.admin.username'),
            passwordHash: $this->stringConfig('pulsar.admin.password_hash'),
        ));
    }

    private function stringConfig(string $key): ?string
    {
        $value = config($key);

        return is_string($value) ? $value : null;
    }
}

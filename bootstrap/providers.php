<?php

use App\Providers\AppServiceProvider;
use App\Providers\Filament\AdminPanelProvider;
use App\Providers\Filament\SetupPanelProvider;

return [
    AppServiceProvider::class,
    AdminPanelProvider::class,
    SetupPanelProvider::class,
];

<?php

use App\Providers\AppServiceProvider;
use App\Providers\Filament\AdminPanelProvider;
use App\Providers\TelegramProvider;

return [
    AppServiceProvider::class,
    TelegramProvider::class,
    AdminPanelProvider::class,
];

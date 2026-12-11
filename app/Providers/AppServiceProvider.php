<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Use the real local time (Malaysia) for every date and time in Servora.
     * Laravel's default is UTC, which is 8 hours behind Malaysia.
     * Change SERVORA_TIMEZONE in .env to use another timezone.
     */
    public function register(): void
    {
        $timezone = (string) env('SERVORA_TIMEZONE', 'Asia/Kuala_Lumpur');

        config(['app.timezone' => $timezone]);
        date_default_timezone_set($timezone);
    }

    public function boot(): void
    {
        //
    }
}

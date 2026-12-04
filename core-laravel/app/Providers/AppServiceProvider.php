<?php

declare(strict_types=1);

namespace App\Providers;

use App\Jobs\SendSafetyViolationAlert;
use Illuminate\Support\Facades\Queue;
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
        // Notifikasi K3 diprioritaskan pada antrean terpisah agar tidak
        // tertahan oleh job reguler pada antrean "default".
        Queue::route(SendSafetyViolationAlert::class, 'alerts');
    }
}

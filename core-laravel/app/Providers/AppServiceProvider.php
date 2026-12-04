<?php

declare(strict_types=1);

namespace App\Providers;

use App\Jobs\SendSafetyViolationAlert;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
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
        RateLimiter::for('attendance', function (Request $request): Limit {
            $key = $request->user()?->getAuthIdentifier() ?? $request->ip();

            return Limit::perMinute(6)->by((string) $key);
        });

        // Notifikasi K3 diprioritaskan pada antrean terpisah agar tidak
        // tertahan oleh job reguler pada antrean "default".
        Queue::route(SendSafetyViolationAlert::class, 'alerts');
    }
}

<?php

declare(strict_types=1);

namespace App\Providers;

use App\Jobs\SendSafetyViolationAlert;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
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
        Gate::define('enroll-face', function (User $user, Employee $employee): bool {
            return in_array($user->role, ['admin', 'hr'], true);
        });

        Gate::define('manage-hr-resources', function (User $user): bool {
            return in_array($user->role, ['admin', 'hr'], true);
        });

        Gate::define('view-hse-dashboard', function (User $user): bool {
            return in_array($user->role, ['admin', 'hr', 'supervisor'], true);
        });

        RateLimiter::for('login', function (Request $request): Limit {
            $email = strtolower((string) $request->input('email', ''));

            return Limit::perMinute(5)->by($email.'|'.$request->ip());
        });

        RateLimiter::for('attendance', function (Request $request): Limit {
            $key = $request->user()?->getAuthIdentifier() ?? $request->ip();

            return Limit::perMinute(6)->by((string) $key);
        });

        RateLimiter::for('face-enrollment', function (Request $request): Limit {
            $key = $request->user()?->getAuthIdentifier() ?? $request->ip();

            return Limit::perHour(10)->by((string) $key);
        });

        // Notifikasi K3 diprioritaskan pada antrean terpisah agar tidak
        // tertahan oleh job reguler pada antrean "default".
        Queue::route(SendSafetyViolationAlert::class, 'alerts');
    }
}

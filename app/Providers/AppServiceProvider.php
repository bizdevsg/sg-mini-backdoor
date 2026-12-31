<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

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
        Gate::define('manage-user-management', fn (User $user): bool => $user->isSuperadmin());
        Gate::define('send-push-notification', fn (User $user): bool => $user->isSuperadmin());
        Gate::define('manage-brochure', fn (User $user): bool => $user->isSuperadmin() || $user->isAdmin());

        RateLimiter::for('login', function (Request $request): Limit {
            $email = Str::lower((string) $request->string('email'));

            return Limit::perMinute(5)->by(Str::transliterate($email.'|'.$request->ip()));
        });

        RateLimiter::for('contact-form', function (Request $request): Limit {
            return Limit::perMinute(10)->by(Str::transliterate('contact-form|'.$request->ip()));
        });

        RateLimiter::for('brochure-sales', function (Request $request): Limit {
            return Limit::perMinute(60)->by('brochure-sales|'.$request->ip());
        });

        RateLimiter::for('brochure-events', function (Request $request): Limit {
            return Limit::perMinute(120)->by('brochure-events|'.$request->ip());
        });

        RateLimiter::for('brochure-content', function (Request $request): Limit {
            return Limit::perMinute(60)->by('brochure-content|'.$request->ip());
        });

        RateLimiter::for('brochure-videos', function (Request $request): Limit {
            return Limit::perMinute(60)->by('brochure-videos|'.$request->ip());
        });

        // API v2: batas per klien (IP + API key). Header X-RateLimit-* dikirim otomatis oleh middleware throttle.
        RateLimiter::for('api-v2', function (Request $request): Limit {
            $key = hash('sha256', (string) $request->header((string) config('api-auth.header', 'X-API-Key'), ''));

            return Limit::perMinute(max(1, (int) config('api-auth.v2_rate_limit', 120)))
                ->by('api-v2|'.$request->ip().'|'.$key);
        });
    }
}

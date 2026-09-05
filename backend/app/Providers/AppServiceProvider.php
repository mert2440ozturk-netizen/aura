<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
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
        RateLimiter::for(
            'auth',
            function (Request $request): Limit {
                $email = strtolower(
                    (string) $request->input(
                        'email',
                        'guest'
                    )
                );

                return Limit::perMinute(10)->by(
                    $email.'|'.$request->ip()
                );
            }
        );

        RateLimiter::for(
            'api',
            function (Request $request): Limit {
                $identifier = $request->user()?->getAuthIdentifier()
                    ?? $request->ip();

                return Limit::perMinute(60)->by(
                    (string) $identifier
                );
            }
        );
    }
}

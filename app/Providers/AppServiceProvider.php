<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        RateLimiter::for('public', fn (Request $r) => Limit::perMinute(180)->by($r->ip()));
        RateLimiter::for('forms', fn (Request $r) => [
            Limit::perMinute(5)->by('forms:'.$r->ip()),
            Limit::perDay(40)->by('forms-day:'.$r->ip()),
        ]);
        RateLimiter::for('login', fn (Request $r) => [
            Limit::perMinute(5)->by('login:'.$r->ip()),
            Limit::perHour(30)->by('login-email:'.strtolower((string) $r->input('email')).'|'.$r->ip()),
        ]);
    }
}

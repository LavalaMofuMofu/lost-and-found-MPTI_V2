<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }

        Paginator::defaultView('partials.pagination');

        RateLimiter::for('laporan', fn (Request $r) => Limit::perMinute((int) config('lostfound.report_limit'))->by($r->ip()));
        RateLimiter::for('masuk', fn (Request $r) => Limit::perMinute(5)->by(mb_strtolower((string) $r->input('email')).'|'.$r->ip()));
        RateLimiter::for('tiket', fn (Request $r) => Limit::perMinute(20)->by($r->ip()));
    }
}

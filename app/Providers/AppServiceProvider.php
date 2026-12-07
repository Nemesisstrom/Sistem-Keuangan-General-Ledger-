<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Cegah lazy loading tersembunyi saat development/testing agar query tetap terukur
        Model::preventLazyLoading(! app()->isProduction());

        // Rate limiter dasar untuk autentikasi
        RateLimiter::for('login', function (Request $request): Limit {
            $email = strtolower((string) $request->input('email', ''));

            return Limit::perMinute(10)->by($email . '|' . $request->ip());
        });

        // Default variabel filter status agar view layout/komponen tidak undefined
        View::composer('*', function ($view): void {
            $data = $view->getData();

            if (! array_key_exists('statusFilter', $data)) {
                $view->with('statusFilter', request()->query('status', 'all'));
            }
        });
    }
}

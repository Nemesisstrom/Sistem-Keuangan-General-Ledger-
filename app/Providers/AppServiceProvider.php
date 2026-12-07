<?php

namespace App\Providers;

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
        View::composer('*', function ($view): void {
            $data = $view->getData();

            if (! array_key_exists('statusFilter', $data)) {
                $view->with('statusFilter', request()->query('status', 'all'));
            }
        });
    }
}

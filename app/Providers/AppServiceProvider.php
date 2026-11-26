<?php

namespace App\Providers;

use App\Models\Setting;
use Illuminate\Pagination\Paginator;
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
        Paginator::defaultView('pagination.custom');
        Paginator::defaultSimpleView('pagination.custom');

        View::composer('*', function ($view) {
            try {
                $site = array_merge(config('eventku'), Setting::allMap());
            } catch (\Throwable) {
                $site = config('eventku');
            }

            $view->with('site', $site);
        });
    }
}

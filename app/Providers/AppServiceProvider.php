<?php

namespace App\Providers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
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
        View::composer('layout', function ($v) {
            $v->with('menu', DB::table('categories')->select('id', 'name', 'slug', 'parent_id')->get());
            $v->with('links', DB::table('pages')->where('published', true)->get(['title', 'slug']));
            $v->with('company', DB::table('settings')->find(1));
        });
    }
}

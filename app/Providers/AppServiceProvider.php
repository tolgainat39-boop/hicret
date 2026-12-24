<?php

namespace App\Providers;

use App\Services\Access;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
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
        foreach (array_keys(Access::ABILITIES) as $ability) {
            Gate::define($ability, fn ($user) => Access::allows($user->role ?? 'Müşteri', $ability));
        }
        View::composer('layout', function ($v) {
            $v->with('menu', DB::table('categories')->select('id', 'name', 'slug', 'parent_id')->get());
            $v->with('links', DB::table('pages')->where('published', true)->get(['title', 'slug']));
            $v->with('company', DB::table('settings')->find(1));
        });
    }
}

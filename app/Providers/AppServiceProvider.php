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
            $v->with('menu', DB::table('categories')->where('show_menu', true)->orderBy('position')->orderBy('id')->select('id', 'name', 'slug', 'parent_id')->get());
            $v->with('links', DB::table('pages')->where('published', true)->orderBy('position')->get(['title', 'slug', 'show_footer', 'show_menu', 'topic']));
            $v->with('company', DB::table('settings')->find(1));
        });
    }
}

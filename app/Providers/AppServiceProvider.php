<?php

namespace App\Providers;

use App\Services\Access;
use App\Services\Communications;
use App\Services\EmailVerification;
use App\Services\Letters;
use Illuminate\Auth\Events\Verified;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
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
        VerifyEmail::toMailUsing(fn ($user, $url) => Letters::auth('E-posta doğrulama', $url, EmailVerification::issue($user)));
        ResetPassword::toMailUsing(fn ($user, $token) => Letters::auth('Şifre sıfırlama', route('password.reset', ['token' => $token, 'email' => $user->email])));
        Event::listen(Verified::class, function ($event) {
            Communications::configure();
            if (in_array(config('mail.default'), ['smtp', 'array'])) {
                Letters::attempt('Hoş geldiniz', fn () => Letters::send($event->user->email, 'Hoş geldiniz', url('/hesabim'), ['{isim}' => $event->user->name]));
            }
        });
        foreach (array_keys(Access::ABILITIES) as $ability) {
            Gate::define($ability, fn ($user) => Access::allows($user->role ?? 'Müşteri', $ability));
        }
        View::composer(['contact', 'page'], function ($v) {
            $v->with('seller', DB::table('settings')->find(1));
        });
        View::composer('layout', function ($v) {
            $v->with('menu', DB::table('categories')->where('show_menu', true)->orderBy('position')->orderBy('id')->select('id', 'name', 'slug', 'parent_id')->get());
            $v->with('links', DB::table('pages')->where('published', true)->orderBy('position')->get(['title', 'slug', 'show_footer', 'show_menu', 'topic']));
            $v->with('company', DB::table('settings')->find(1));
        });
    }
}

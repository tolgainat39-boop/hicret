<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\Cache;

class EmailVerification
{
    private static function key(User $user): string
    {
        return 'email-verify:'.$user->id.':'.hash('sha256', $user->email);
    }

    public static function issue(User $user): string
    {
        $code = (string) random_int(100000, 999999);
        $key = self::key($user);
        Cache::put($key, hash_hmac('sha256', $key.$code, config('app.key')), now()->addMinutes(10));

        return $code;
    }

    public static function confirm(User $user, string $code): bool
    {
        $key = self::key($user);

        return (bool) Cache::lock($key.':lock', 10)->get(function () use ($key, $user, $code) {
            if (! hash_equals((string) Cache::get($key), hash_hmac('sha256', $key.$code, config('app.key')))) {
                return false;
            }
            Cache::forget($key);
            if ($user->markEmailAsVerified()) {
                event(new Verified($user));
            }

            return true;
        });
    }
}

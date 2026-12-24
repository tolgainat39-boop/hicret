<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Communications
{
    public static function configure(): void
    {
        $smtp = DB::table('settings')->value('smtp');
        if (! $smtp) {
            return;
        }
        $options = decrypt($smtp);
        config(['mail.default' => 'smtp', 'mail.mailers.smtp' => [
            'transport' => 'smtp', 'scheme' => $options['port'] == 465 ? 'smtps' : 'smtp', 'require_tls' => true, 'host' => $options['host'], 'port' => (int) $options['port'], 'username' => $options['username'], 'password' => $options['secret'], 'timeout' => 12,
        ], 'mail.from' => ['address' => $options['sender'], 'name' => $options['label']]]);
        app('mail.manager')->purge('smtp');
    }

    public static function alert(string $title, string $path = '/panel'): void
    {
        DB::table('alerts')->insert(compact('title', 'path') + ['created_at' => now()]);
    }

    public static function basket(): void
    {
        if (! session()->has('basket_ref')) {
            session(['basket_ref' => Str::random(48)]);
        }
        $reference = hash('sha256', session('basket_ref'));
        $items = session('cart', []);
        if (! $items) {
            DB::table('baskets')->where('reference', $reference)->delete();

            return;
        }
        DB::table('baskets')->upsert([['reference' => $reference, 'user_id' => auth()->id(), 'items' => json_encode($items), 'created_at' => now(), 'updated_at' => now()]], ['reference'], ['user_id', 'items', 'updated_at']);
    }
}

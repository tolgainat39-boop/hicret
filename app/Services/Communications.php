<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Communications
{
    public static function mailProfile(): array
    {
        return json_decode(file_get_contents(base_path('deploy/mail-profile.json')), true, 512, JSON_THROW_ON_ERROR) + ['label' => DB::table('settings')->value('title')];
    }

    public static function configure(): void
    {
        $smtp = DB::table('settings')->value('smtp');
        if (! $smtp) {
            return;
        }
        self::applySmtp(decrypt($smtp));
    }

    public static function applySmtp(array $options): void
    {
        config(['mail.default' => 'smtp', 'mail.mailers.smtp' => [
            'transport' => 'smtp', 'scheme' => $options['port'] == 465 ? 'smtps' : 'smtp', 'require_tls' => true, 'host' => $options['host'], 'port' => (int) $options['port'], 'username' => $options['username'], 'password' => $options['secret'], 'timeout' => 12,
        ], 'mail.from' => ['address' => $options['sender'], 'name' => $options['label']]]);
        app('mail.manager')->purge('smtp');
        if (! empty($options['local']) && (int) $options['port'] === 465) {
            $stream = app('mail.manager')->mailer('smtp')->getSymfonyTransport()->getStream();
            $stream->setHost('127.0.0.1')->setStreamOptions(['ssl' => ['peer_name' => $options['host'], 'verify_peer' => true, 'verify_peer_name' => true]]);
        }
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

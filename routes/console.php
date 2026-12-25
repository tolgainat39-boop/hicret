<?php

use App\Jobs\Backup;
use App\Jobs\Outreach;
use App\Jobs\StockNotice;
use App\Models\User;
use App\Services\Communications;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('hicret:admin', function () {
    if (User::where('role', 'Süper Yönetici')->exists() && ! $this->confirm('Başka bir süper yönetici oluşturulsun mu?')) {
        return 0;
    }
    $email = $this->ask('Yönetici e-postası');
    $password = $this->secret('Parola (en az 14 karakter)');
    validator(compact('email', 'password'), ['email' => 'required|email|unique:users', 'password' => 'required|min:14|max:72'])->validate();
    User::forceCreate(compact('email', 'password') + ['name' => 'Yönetici', 'role' => 'Süper Yönetici']);
});

Schedule::call(function () {
    DB::table('visits')->where('day', '<', today()->subDays(31))->delete();
    DB::table('baskets')->where('updated_at', '<', now()->subDays(30))->delete();
})->name('gecici-kayitlar')->daily();

Artisan::command('hicret:health', function () {
    $db = DB::connection();
    if (! $db->getPdo() || ! $db->table('settings')->where('id', 1)->exists() || ! is_readable(public_path('build/manifest.json')) || ! is_writable(storage_path('app/private')) || ! is_link(public_path('storage')) || ! config('app.key') || (app()->isProduction() && config('app.debug'))) {
        $this->error('Kurulum kontrolleri başarısız.');

        return 1;
    }
    $this->info('Veritabanı, anahtar, ön yüz ve depolama hazır.');

    return 0;
});

Schedule::job(new Backup)->dailyAt('03:15')->when(fn () => Backup::ready() && DB::table('settings')->value('daily_backup'));

Schedule::call(function () {
    $hours = DB::table('settings')->value('reminder_hours');
    if ($hours) {
        Outreach::awaiting($hours);
    }
})->name('odeme-hatirlatmalari')->hourly()->withoutOverlapping();

Schedule::call(function () {
    DB::table('stock_alerts')->join('products', 'stock_alerts.product_id', '=', 'products.id')
        ->whereNull('stock_alerts.sent_at')->where('products.active', true)->where('products.purchasable', true)->whereColumn('products.stock', '>=', 'products.minimum')
        ->select('stock_alerts.id')->chunkById(100, function ($rows) {
            foreach ($rows as $row) {
                StockNotice::dispatch($row->id);
            }
        }, 'stock_alerts.id', 'id');
})->name('stok-bildirimleri')->everyFifteenMinutes()->withoutOverlapping();

Artisan::command('hicret:posta', function () {
    $profile = Communications::mailProfile();
    $this->info($profile['username'].' · '.$profile['host'].' · 465/TLS veya 587/STARTTLS');
    if (DB::table('settings')->value('smtp') && ! $this->confirm('Mevcut SMTP ayarı başarılı doğrulamadan sonra değiştirilsin mi?')) {
        return 1;
    }
    $profile['secret'] = $this->secret('Destek posta kutusunun parolası');
    if (! is_string($profile['secret']) || $profile['secret'] === '') {
        return 1;
    }
    $domain = $profile['host'];
    $hosts = [$domain, 'mail.'.$domain];
    $server = gethostname();
    if ($server && str_contains($server, '.') && filter_var($server, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)) {
        $hosts[] = $server;
    }
    $targets = [];
    foreach (array_unique($hosts) as $host) {
        foreach ([465, 587] as $port) {
            $targets[] = [$host, $port, true];
        }
    }
    $targets[] = [$domain, 465, false];
    $targets[] = [$domain, 587, false];
    foreach ($targets as [$host, $port, $local]) {
        $profile['host'] = $host;
        $profile['port'] = $port;
        $profile['local'] = $local;
        $this->line(($local ? 'Yerel' : 'DNS')." · $host · $port");
        try {
            Communications::applySmtp($profile);
            $transport = app('mail.manager')->mailer('smtp')->getSymfonyTransport();
            $transport->start();
            $authenticated = preg_match('/< 235[ -]/', $transport->getStream()->getDebug());
            $transport->stop();
            if (! $authenticated) {
                $this->warn('SMTP oturum açma onayı alınamadı.');

                continue;
            }
        } catch (Throwable $error) {
            $message = strtolower($error->getMessage());
            if (str_contains($message, 'failed to authenticate') || $error->getCode() === 535) {
                $this->error('SMTP oturum açma reddedildi. Posta hesabını ve parolayı kontrol edin. Ayarlar değiştirilmedi.');

                return 1;
            }
            $this->warn(match (true) {
                str_contains($message, 'certificate'), str_contains($message, 'peer certificate') => 'Sertifika veya sunucu adı doğrulanamadı.',
                str_contains($message, 'refused') => 'Port bağlantıyı reddetti.',
                str_contains($message, 'timed out') => 'Bağlantı zaman aşımı.',
                str_contains($message, 'tls'), str_contains($message, 'ssl') => 'TLS bağlantısı kurulamadı.',
                str_contains($message, 'getaddrinfo') => 'DNS çözümlemesi başarısız.',
                default => 'SMTP bağlantısı başarısız · '.get_class($error).' · '.(int) $error->getCode(),
            });

            continue;
        }
        DB::table('settings')->where('id', 1)->update(['smtp' => encrypt($profile)]);
        $this->info('SMTP bağlantısı doğrulandı ve kaydedildi. Test adresi · /panel/bildirim?bolum=test');

        return 0;
    }
    $this->error('Ayarlar değiştirilmedi.');

    return 1;
});

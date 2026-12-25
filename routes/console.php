<?php

use App\Jobs\Backup;
use App\Jobs\Outreach;
use App\Jobs\StockNotice;
use App\Models\User;
use App\Services\Communications;
use App\Services\Finance;
use App\Services\MarketCatalogue;
use App\Services\SiteContent;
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

Artisan::command('hicret:icerik', function () {
    $s = DB::table('settings')->find(1);
    $drafts = DB::table('pages')->whereIn('slug', SiteContent::LEGAL)->where('published', false)->get();
    $pending = $drafts->filter(fn ($page) => $page->body === SiteContent::text($page->slug));
    foreach ($drafts->except($pending->keys()->all()) as $page) {
        $this->warn("Özel taslak korundu. Panelden inceleyin · $page->title");
    }
    if ($pending->isEmpty()) {
        $this->info('Yayımlanacak standart taslak yok.');

        return 0;
    }
    $this->line(SiteContent::seller($s));
    if (! filter_var($s->email, FILTER_VALIDATE_EMAIL)) {
        $this->error('Panelden firma e-posta adresini tamamlayın.');

        return 1;
    }
    $phone = $s->phone ?: $this->ask('Firmanın müşteriler için telefon numarası');
    $carrier = $pending->contains(fn ($p) => str_contains($p->body, '{tasiyici}')) ? $this->ask('Tüketici iadelerinde ücretsiz gönderim için anlaşmalı taşıyıcı adı') : null;
    if (! preg_match('/^\+?[0-9 ()-]{10,24}$/D', (string) $phone) || strlen(preg_replace('/\D/', '', $phone)) < 10 || ($pending->contains(fn ($p) => str_contains($p->body, '{tasiyici}')) && ! preg_match('/^[\pL\d][\pL\d .&()\x27-]{1,119}$/uD', (string) $carrier))) {
        $this->error('Telefon veya taşıyıcı eksik ya da geçersiz. Taslaklar korunuyor.');

        return 1;
    }
    $this->line($pending->pluck('title')->implode(' · '));
    $this->line("Telefon · $phone   İade taşıyıcısı · $carrier");
    if (! $this->confirm('Metinleri firma adına inceleyip onayladınız mı? Yayına alınsın mı?')) {
        $this->info('Taslaklar korunuyor. /panel/isletme?bolum=sayfa üzerinden düzenleyebilirsiniz.');

        return 0;
    }
    DB::transaction(function () use ($s, $phone, $carrier, $pending) {
        $current = DB::table('settings')->lockForUpdate()->find(1);
        if (SiteContent::seller($s) !== SiteContent::seller($current)) {
            throw new RuntimeException('Firma bilgileri değişti. Yeniden kontrol edin.');
        }
        DB::table('settings')->where('id', 1)->update(['phone' => $phone]);
        foreach ($pending as $p) {
            $row = DB::table('pages')->where('id', $p->id)->lockForUpdate()->first();
            if ($row != $p) {
                throw new RuntimeException('Taslak değişti. Yeniden kontrol edin.');
            }
            DB::table('pages')->where('id', $p->id)->update(['published' => true, 'body' => str_replace('{tasiyici}', (string) $carrier, $p->body), 'updated_at' => now()]);
            Finance::audit(0, 'SSH firma onayı · '.$p->slug);
        }
    });
    $this->info($pending->count().' sayfa yayımlandı.');
});

Artisan::command('hicret:katalog-20261225', function () {
    foreach (MarketCatalogue::import() as $sku => $result) {
        $this->line("$sku · $result");
    }
})->purpose('25 Aralık 2026 fiyat araştırmasındaki ürünleri stok tanımlamadan teklif için yayımla');

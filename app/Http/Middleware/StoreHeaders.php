<?php

namespace App\Http\Middleware;

use App\Services\Communications;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StoreHeaders
{
    public function handle(Request $r, Closure $next)
    {
        if ($r->isMethod('post') && $r->is('kayit', 'takip', 'dogrula', 'panel/gonder/*', 'panel/bildirim/test', 'panel/hatirlat/*')) {
            Communications::configure();
            if (config('mail.default') === 'log' && $r->is('kayit', 'takip', 'dogrula')) {
                return back()->withErrors(['mail' => 'E-posta hizmeti henüz kullanıma açılmadı.']);
            }
        }
        if ($r->is('/', 'katalog', 'kategori/*', 'marka/*', 'urun/*', 'sepet', 'siparis', 'kayit', 'oneri', 'merchant.xml')) {
            $flags = DB::table('settings')->select('maintenance', 'registration')->find(1);
            if ($flags->maintenance && $r->user()?->role !== 'Süper Yönetici') {
                return response('Mağaza bakımda. Lütfen daha sonra tekrar deneyin.', 503, ['Retry-After' => '3600']);
            }
            if ($r->is('kayit') && ! $flags->registration) {
                return back()->withErrors(['registration' => 'Yeni kayıtlar kapalı.']);
            }
        }
        $response = $next($r);
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'no-referrer');
        $response->headers->set('Permissions-Policy', 'geolocation=(), microphone=()');
        if ($r->is('panel', 'panel/*', 'hesabim', 'siparis/*', 'talep/*', 'parola/*', 'sepet')) {
            $response->headers->set('Cache-Control', 'private, no-store');
        }
        if ($r->isMethod('GET') && $response->isSuccessful() && $r->is('/', 'katalog', 'urun/*', 'bilgi/*', 'sepet', 'iletisim') && ! preg_match('/bot|crawl|spider|headless/i', $r->userAgent() ?? '') && DB::table('settings')->value('analytics')) {
            $visitor = hash_hmac('sha256', $r->session()->remember('visitor_ref', fn () => bin2hex(random_bytes(24))).today()->toDateString(), config('app.key'));
            $ua = $r->userAgent() ?? '';
            $browser = match (true) {
                str_contains($ua, 'Edg') => 'Edge',str_contains($ua, 'Firefox') => 'Firefox',str_contains($ua, 'Chrome') => 'Chrome',str_contains($ua, 'Safari') => 'Safari',default => 'Diğer'
            };
            $device = preg_match('/Mobile|Android|iPhone/i', $ua) ? 'Mobil' : 'Masaüstü';
            $source = substr((string) parse_url($r->headers->get('referer', ''), PHP_URL_HOST), 0, 200);
            DB::table('visits')->upsert([compact('visitor', 'browser', 'device', 'source') + ['page' => mb_substr($r->path(), 0, 200), 'day' => today()->toDateString(), 'seen' => now()]], ['visitor'], ['page', 'seen']);
        }

        return $response;
    }
}

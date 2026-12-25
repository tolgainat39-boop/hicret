<?php

use App\Services\SiteContent;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            DB::table('settings')->where('id', 1)->where(fn ($q) => $q->whereNull('email')->orWhere('email', ''))->update(['email' => 'destek@hicretendustri.com']);
            foreach (['hakkimizda', 'sss', ...SiteContent::LEGAL] as $slug) {
                $live = ! in_array($slug, SiteContent::LEGAL, true);
                DB::table('pages')->where('slug', $slug)->where('published', false)->whereRaw("TRIM(body) = ''")->update([
                    'body' => SiteContent::text($slug), 'published' => $live, 'show_footer' => true, 'updated_at' => now(),
                ]);
            }
            foreach ([
                'banka-hesap-bilgileri' => ['Banka hesap bilgileri ve güvenli ödeme', null],
                'jenerator-bakim-kontrol-listesi' => ['Jeneratör bakımı için kontrol listesi', 'Bakım ve servis'],
                'basincli-hava-kurutucu-secimi' => ['Basınçlı hava kurutucu nasıl seçilir?', 'Kompresör seçimi'],
                'portatif-jenerator-secimi' => ['Portatif jeneratör seçerken nelere dikkat edilmeli?', 'Jeneratör seçimi'],
            ] as $slug => [$title,$topic]) {
                if (! DB::table('pages')->where('slug', $slug)->orWhere('title', $title)->exists()) {
                    DB::table('pages')->insert(compact('slug', 'title', 'topic') + [
                        'body' => SiteContent::text($slug), 'published' => true, 'show_footer' => ! $topic,
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
            }
        });
    }
};

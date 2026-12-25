<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TEXTS = [
        'Hoş geldiniz' => 'Üyeliğiniz doğrulandı. Hesabınızdan sipariş ve tekliflerinizi takip edebilirsiniz.',
        'E-posta doğrulama' => 'Üyeliğinizi tamamlamak için e-posta adresinizi doğrulayın.',
        'Şifre sıfırlama' => 'Yeni parola oluşturmak için bağlantıyı açın. Bu isteği siz yapmadıysanız mesajı dikkate almayın.',
        'Sepet hatırlatması' => 'Sepetinizi aynı cihazdan inceleyebilirsiniz.',
        'Ödeme hatırlatması' => '{siparis} numaralı siparişiniz ödeme bekliyor.',
        'Talep yanıtı' => '{talep} numaralı talebinizin yanıtını inceleyebilirsiniz.',
        'Kurumsal teklif' => '{talep} numaralı teklifinizi inceleyebilirsiniz.',
        'Stok bildirimi' => '{urun} yeniden stokta.',
        'Ödeme İnceleniyor' => '{siparis} için ödeme incelemesi başladı.',
        'Kampanya' => '{mesaj}',
        'Kupon' => '{mesaj}',
    ];

    public function up(): void
    {
        Schema::table('campaigns', function (Blueprint $t) {
            $t->string('segment')->default('Tümü');
            $t->string('kind')->default('Kampanya');
        });
        foreach (self::TEXTS as $state => $body) {
            DB::table('templates')->insert(['state' => $state, 'subject' => in_array($state, ['Kampanya', 'Kupon']) ? '{konu}' : $state, 'body' => $body]);
        }
    }

    public function down(): void
    {
        DB::table('templates')->whereIn('state', array_keys(self::TEXTS))->delete();
        Schema::table('campaigns', fn (Blueprint $t) => $t->dropColumn(['segment', 'kind']));
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const GUIDES = [
        'jeneratorler' => 'Jeneratör seçiminde aynı anda çalışacak cihazların toplam gücünü ve motorların kalkış akımını dikkate alın. Dizel, benzinli ve inverter jeneratör modellerini kVA, faz ve yakıt türüne göre karşılaştırın.',
        'hava-kompresorleri' => 'Hava kompresörü seçerken aletlerin çalışma basıncını (bar) ve ihtiyaç duyduğu hava debisini (L/dk) karşılaştırın. Vidalı ve pistonlu kompresörlerde tank hacminin yanında çalışma süresini de değerlendirin.',
        'endustriyel-ekipmanlar' => 'Basınçlı hava ekipmanları, filtreler ve bakım parçaları için cihazınızın model kodunu, bağlantı ölçüsünü ve çalışma koşullarını kontrol edin.',
        'dizel-jeneratorler' => 'Dizel jeneratörleri karşılaştırırken sürekli güç ile acil durum gücünü ayrı değerlendirin. Yakıt tüketimini aynı yük oranında karşılaştırın ve kurulum alanında havalandırma için yeterli yer ayırın.',
        'benzinli-jeneratorler' => 'Benzinli jeneratör seçiminde sürekli çıkış gücü, priz tipi ve taşınabilirlik önemlidir. Karbonmonoksit tehlikesi nedeniyle jeneratörü yalnızca açık havada, kapı ve pencerelerden uzakta çalıştırın.',
        'inverter-jeneratorler' => 'İnverter jeneratör seçerken bağlayacağınız elektronik cihazların güç ihtiyacını ve üreticinin izin verdiği gerilim dalgalanmasını kontrol edin.',
        'kabinli-jeneratorler' => 'Kabinli jeneratörlerde ses seviyesini aynı ölçüm mesafesinde karşılaştırın. Kurulum alanını belirlerken servis kapılarının açılma payını ve hava akışını hesaba katın.',
        'vidali-kompresorler' => 'Vidalı kompresörlerde ihtiyaç duyduğunuz basınçta sağlanan serbest hava debisini inceleyin. Vardiya boyunca hava talebi değişiyorsa farklı yüklerdeki enerji tüketimini karşılaştırın.',
        'pistonlu-kompresorler' => 'Pistonlu kompresör seçiminde tank kapasitesi, motor gücü ve izin verilen çalışma çevrimini birlikte inceleyin. Tank hacmi tek başına sürekli hava debisini göstermez.',
        'yagsiz-kompresorler' => 'Yağsız kompresör alırken uygulamanızın hava kalitesi gereksinimlerini belirleyin. Nem ve partikül sınırlarına göre kurutucu ve filtre ihtiyacını ayrıca değerlendirin.',
    ];

    public function up(): void
    {
        if (! Schema::hasColumn('settings', 'home_title')) {
            Schema::table('settings', function (Blueprint $table) {
                $table->string('home_title', 150)->nullable();
                $table->string('home_meta', 250)->nullable();
            });
        }
        foreach (self::GUIDES as $slug => $text) {
            DB::table('categories')->where('slug', $slug)->whereNull('description')->update(['description' => $text]);
        }
    }

    public function down(): void
    {
        foreach (self::GUIDES as $slug => $text) {
            DB::table('categories')->where('slug', $slug)->where('description', $text)->update(['description' => null]);
        }
        Schema::table('settings', fn (Blueprint $table) => $table->dropColumn(['home_title', 'home_meta']));
    }
};

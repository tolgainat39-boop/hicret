<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const POSTS = [
        'jenerator-gucu-kva-kw-hesabi' => [
            'title' => 'Kaç kVA jeneratör gerekir? kW ve kVA hesabı',
            'topic' => 'Jeneratör seçimi',
            'meta' => 'Jeneratör gücünü belirlerken kW, kVA, güç faktörü ve motor kalkış akımını örnek bir atölyenin yük listesiyle değerlendirin.',
            'body' => <<<'TEXT'
Bir atölye için jeneratör seçerken önce elektrik kesintisinde hangi cihazların çalışmaya devam edeceğini belirleyin. Aydınlatma, pompalar ve üretim makineleri için ayrı satırlar açın. Her satıra cihazın elektrik giriş gücünü, faz sayısını ve aynı anda çalışacak cihaz adedini yazın. Motor etiketindeki mekanik çıkış gücü, elektrik giriş gücünden farklı olabilir.

kVA ve kW arasındaki fark

kW aktif gücü, kVA görünür gücü ifade eder. Toplam yükün güç faktörünü biliyorsanız görünür gücü hesaplamak için aktif gücü güç faktörüne bölün. Örneğin aynı anda 12 kW elektrik tüketen ve toplam güç faktörü 0,8 olan bir atölyede görünür güç 12 ÷ 0,8 = 15 kVA olur. Güç faktörü her işletmede aynı değildir.

Motorlar ilk çalıştığında ne olur?

Örnekteki 15 kVA, yükler normal çalışma hızındayken hesaplanan değerdir. Bir kompresörün motoru devreye girdiğinde kısa süreli daha yüksek akım çekebilir. Üreticiden kalkış akımını ve yol verme yöntemini öğrenin. Diğer cihazlar çalışırken en büyük motorun devreye girdiği durumu da hesaba katın.

Teklif isterken hangi bilgileri vermelisiniz?

Yük listenizi, şebeke gerilimini, beklenen günlük çalışma süresini ve kurulum yerinin rakımını paylaşın. Teklifleri aynı çalışma sınıfındaki kW ve kVA değerleriyle karşılaştırın. Acil durum gücünü sürekli çalışma kapasitesi olarak kullanmayın. Nihai kapasiteyi, faz dağılımını ve transfer panosunu yetkili bir elektrik uzmanıyla doğrulayın.
TEXT,
        ],
        'hava-kompresoru-debi-ve-tank-secimi' => [
            'title' => 'Hava kompresöründe debi, basınç ve tank hacmi nasıl seçilir?',
            'topic' => 'Kompresör seçimi',
            'meta' => 'Atölyeniz için gereken hava debisini L/dk cinsinden hesaplayın. Tank hacmi, bar değeri ve vidalı ya da pistonlu kompresör seçimini karşılaştırın.',
            'body' => <<<'TEXT'
Kompresör seçimine hava tüketen aletlerin listesini çıkararak başlayın. Her aletin istediği çalışma basıncını bar, serbest hava tüketimini L/dk cinsinden kaydedin. Karşılaştırdığınız tüketim ve debi değerlerinin aynı referans koşullarında verildiğini kontrol edin.

İki alet birlikte çalışırsa

Aynı anda 6 bar basınçta çalışan iki aletin biri 180, diğeri 250 L/dk serbest hava tüketiyorsa birlikte çalıştıkları sürede 430 L/dk gerekir. Basınç değerleri toplanmaz. Hat, filtre ve kurutucudaki basınç düşümlerini ayrıca değerlendirin. Kaçaklar ve gelecekte eklenecek cihazlar toplam ihtiyacı artırabilir.

Tank hacmi ile hava debisi arasındaki fark

Litre cinsinden tank hacmi havanın depolandığı alanı gösterir. Büyük bir tank kısa talep artışlarını karşılamaya yardımcı olur. Ancak sürekli tüketim kompresörün sağladığı debiden yüksekse tank basıncı zamanla düşer. Teknik katalogda emiş debisi yerine ihtiyaç duyduğunuz çalışma basıncındaki serbest hava verimini (FAD) arayın.

Vidalı mı, pistonlu mu?

Aralıklı çalışan bir atölyede pistonlu modellerin izin verilen çalışma ve dinlenme sürelerini inceleyin. Uzun vardiyalarda kesintisiz hava gerekiyorsa sürekli çalışmaya uygun vidalı modelleri de karşılaştırın. Enerji tüketimini karşılaştırırken aynı basınçta aynı debiyi sağlayan cihazları ve boşta çalışma sürelerini esas alın.
TEXT,
        ],
    ];

    public function up(): void
    {
        foreach (self::POSTS as $slug => $post) {
            if (! DB::table('pages')->where('slug', $slug)->orWhere('title', $post['title'])->exists()) {
                DB::table('pages')->insert($post + ['slug' => $slug, 'published' => true, 'show_footer' => false, 'created_at' => now(), 'updated_at' => now()]);
            }
        }
    }
};

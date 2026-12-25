php artisan hicret:admin ile yönetici oluşturun. /giris üzerinden panele girin. Ürün yükleme, sipariş inceleme, banka tanımlama ve işlem geçmişi /panel içindedir.

/panel/roller üzerinden doğrulanmış bir hesaba rol verilir. Finans yetkisi için telefonu ayrıca bağlayın. /hesabim sayfasından TOTP doğrulamasını etkinleştirin. Yetki değişiminde oturumları kapatmak için database oturum sürücüsü kullanın. /panel/katalog ürün, stok, marka, kategori ve özellikler içindir. /panel/vitrin bannerlar, logolar ve bölümleri yönetir.

/panel/talepler teklif, destek ve yorum denetimi içindir. /panel/bildirim üzerinden SMTP, sipariş şablonları ve oturum sayımı yönetilir. /panel/rapor satışları, bekleyen siparişleri ve bir saat işlem görmemiş sepetleri gösterir. /panel/aktar SKU bazında CSV, XLSX ve XML aktarır. İlk 1000 kayda kadar önizleyin, hatalı satırları kontrol edin ve onaylayın. Ürün oluşturulduğunda görsel ekleyip yayımlayın.

Rol izinleri /panel/roller üzerinden değiştirilebilir. Finans grubu, SMTP, roller, sistem ayarları ve yedekleme yönetimi süper yöneticiye aittir. /panel/sistem mağaza durumu, kayıt ve satış anahtarları, yedekleme ve 301 yönlendirmelerini sunar. /panel/pazarlama üzerinden doğrulanmış ve izinli hesaplara gönderim öncesi taslak oluşturulur. Ödeme hatırlatıcısı kapalı gelir. Gerçek müşteriye gönderim öncesinde izin ve metinleri denetleyin.

/panel/manuel SKU ve adet ile taslak oluşturur. Müşterinin özel bağlantıda e-posta doğrulaması, sepet ve sözleşme onayı gerekir. Bağlantı 24 saat geçerlidir. Stok ancak sipariş oluştuğunda ayrılır. Kargo ücretine ürün başına ek ücret ve yukarı yuvarlanan toplam kg başına fiyat eklenebilir. Teklif zorunlu ürün doğrudan satın alınamaz.

Teklife ilk ürünün yanına en fazla 49 farklı aktif SKU eklenebilir. Teklif kabul edildiğinde kalemler birlikte sepete alınır. Bir kalemi çıkarmak teklifin tamamını kaldırır.

Toplu ürün işlemlerinde SKU listesini girin ve değişim miktarını belirtin. Yüzde ve TL için iki ondalık basamak, stok için tam sayı kullanın. Önizleme 10 dakika geçerlidir. Arada ürün değişirse yeniden önizleyin.

## Güvenlik ve vitrin
İkinci adımı etkinleştirdiğinizde sekiz kurtarma kodunu çevrimdışı saklayın. Her kod bir kez geçerlidir. Cihaz kaybında giriş ve ikinci adımı kapatma için ayrı kod gerekir. Önceden etkinleştirilmiş hesaplarda kod üretmek için çalışan doğrulayıcıyla ikinci adımı kapatıp yeniden kurun.

/panel/vitrin üzerinden üst bağlantıları sıralayın. Alt bilgi ve kategori menüsüne kısayol ekleyebilirsiniz. Her satır örnekteki biçimdedir.

    üst | Ürünler | /katalog
    alt | Bize ulaşın | /iletisim

GA4 veya GTM kimliğini boş bırakmak harici ölçümü kapatır. İzin tercihleri tarayıcıda tutulur. GTM kapsayıcısının içeriğini ve çerez politikasını yayın öncesi inceleyin. Yerel ziyaretçi istatistiklerinin ayrı anahtarı vardır.

## Ticari kurallar
İşletme panelinde bir paket için 2–20 farklı SKU yazın. Her birinden en az bir ürün gerekir. Kuponlar yalnız tamamında birleştirme açıksa birlikte çalışır. En fazla beş kod, tanımlama sırasıyla kalan uygun tutara uygulanır. İptal sırasında kullanım hakları geri verilir. İlçeleri il seçtikten sonra virgülle ayırın. Boş ilçe listesi ilin tamamını kapsar.

Toplu düzenlemede kategori, yayın durumu veya SEO seçebilirsiniz. SEO başlık ve açıklamasında {urun}, {marka} ve {sku} kullanın. Kapaksız ürün yayınlanamaz. Kapak, galeri, kategori ve marka yüklemelerinde 12 megapiksel sınırı vardır. Görsellerin uzun kenarı en çok 1920 piksel olur.

Pazarlama panelinde iletişim izni olan doğrulanmış hesaplar arasından grup seçin. Gönderimden önce taslağı inceleyin. Şablonlardaki {konu}, {mesaj}, {talep}, {urun} ve {siparis} alanlarını koruyun. İzin ve grup uygunluğu kuyrukta tekrar denetlenir.

Otomatik kampanya için kişisel kısıt kullanmadan otomatik uygulamayı seçin. Paket, SKU, kategori, marka veya tüm sepet kapsamı belirleyebilirsiniz. Kod girilmezse uygun kampanyalardan en yüksek indirimi veren tek kampanya uygulanır. Toplamı sıfırlayan otomatik kampanyalar havale akışına alınmaz. Müşteri kod girerse manuel kuponlar önceliklidir. Teklif fiyatları ayrı tutulur.

Menü hedeflerine mevcut kategori, marka ve yayımlanmış içerik yolları dahildir. Ürünler sütunu için ürünler, mobil alt çubuk için mobil bölgesini kullanın. Yayından kaldırılan hedefler otomatik gizlenir.

Süper yönetici Bildirim ve e-posta → E-posta testi bölümünde tek şablonu veya tümünü yalnızca girilen adrese gönderebilir. Toplu testte sayfayı açık tutun. Sonuçlar SMTP kabulünü gösterir. Rutin işlemler mevcut oturum ve rol izinlerini kullanır. Parola değişikliği ve iki aşamalı doğrulama ayarları ayrıca korunur.

Ürün eklerken veya düzenlerken Marka altında Yeni marka ekle seçeneğini kullanın. Kaydet ve seç markayı hemen oluşturur. Ürünü kaydetmeden çıkarsanız marka katalogda kalır. Sistem → Genel ayarlar altında ana sayfa SEO başlığı, meta açıklaması ve Search Console doğrulama kodu bulunur.

İçerik güncellemesi yalnızca boş taslakları doldurur. /panel/isletme?bolum=sayfa üzerinden metinleri düzenleyebilirsiniz. Satış ve iade koşullarında {tasiyici} alanını değiştirin. Bu sayfalarda firma bilgileri merkezden gelir. ## ile başlayan satırlar alt başlıktır.

25 Aralık 2026 ürünleri için uygulama dizininde php artisan hicret:katalog-20261225 komutu çalıştırılır. Aynı SKU veya model korunur. Eşleşmeler resources/catalog/2026-12-25/products.json içindedir. Cimri ürün sayfasındaki aynı model için farklı satıcı adlarıyla listelenen üç perakende fiyatın ortancası alınır. %65 karşılığı kuruşa yuvarlanır ve KDV dahil tek fiyat olarak kaydedilir. Otomatik güncelleme yoktur. Temsili görseli lisanslı fotoğrafla değiştirin. Ürün ve stok ekranında maliyet, vergi, stok ve nakliyeyi doğruladıktan sonra Satın alınabilir seçeneğini açın.

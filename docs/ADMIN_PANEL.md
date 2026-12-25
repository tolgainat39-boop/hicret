php artisan hicret:admin ile yönetici oluşturun. /giris üzerinden panele girin. Ürün yükleme, sipariş inceleme, banka tanımlama ve işlem geçmişi /panel içindedir.

/panel/roller üzerinden doğrulanmış bir hesaba rol verilir. Finans yetkisi için telefonu ayrıca bağlayın. /hesabim sayfasından TOTP doğrulamasını etkinleştirin. Yetki değişiminde oturumları kapatmak için database oturum sürücüsü kullanın. /panel/katalog ürün, stok, marka, kategori ve özellikler içindir. /panel/vitrin bannerlar, logolar ve bölümleri yönetir.

/panel/talepler teklif, destek ve yorum denetimi içindir. /panel/bildirim üzerinden SMTP, sipariş şablonları ve oturum sayımı yönetilir. /panel/rapor satışları, bekleyen siparişleri ve bir saat işlem görmemiş sepetleri gösterir. /panel/aktar SKU bazında CSV, XLSX ve XML aktarır. İlk 1000 kayda kadar önizleyin, hatalı satırları kontrol edin ve parolayla onaylayın. Ürün oluşturulduğunda görsel ekleyip yayımlayın.

Rol izinleri /panel/roller üzerinden değiştirilebilir. Finans grubu, SMTP, roller, sistem ayarları ve yedekleme yönetimi süper yöneticiye aittir. /panel/sistem mağaza durumu, kayıt ve satış anahtarları, yedekleme ve 301 yönlendirmelerini sunar. /panel/pazarlama üzerinden doğrulanmış ve izinli hesaplara gönderim öncesi taslak oluşturulur. Ödeme hatırlatıcısı kapalı gelir. Gerçek müşteriye gönderim öncesinde izin ve metinleri denetleyin.

/panel/manuel SKU ve adet ile taslak oluşturur. Müşterinin özel bağlantıda e-posta doğrulaması, sepet ve sözleşme onayı gerekir. Bağlantı 24 saat geçerlidir. Stok ancak sipariş oluştuğunda ayrılır. Kargo ücretine ürün başına ek ücret ve yukarı yuvarlanan toplam kg başına fiyat eklenebilir. Teklif zorunlu ürün doğrudan satın alınamaz.

Teklife ilk ürünün yanına en fazla 49 farklı aktif SKU eklenebilir. Teklif kabul edildiğinde kalemler birlikte sepete alınır. Bir kalemi çıkarmak teklifin tamamını kaldırır.

Toplu ürün işlemlerinde SKU listesini girin ve değişim miktarını belirtin. Yüzde ve TL için iki ondalık basamak, stok için tam sayı kullanın. Önizleme 10 dakika geçerlidir. Arada ürün değişirse yeniden önizleyin.

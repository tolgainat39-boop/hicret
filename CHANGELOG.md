# İlk geliştirme sürümü
Laravel mağaza, finans paneli ve Çınar IBAN onayı eklendi.

## Sipariş ve üyelik
Kurumsal fatura, il ve ilçe, kargo ücreti, kupon, yasal metinler, stok iadesi, geçmiş, müşteri hesapları, favoriler ve karşılaştırma eklendi.

## Katalog ve güvenlik
Ürün ve kategori yönetimi, varyasyon grupları, fiyat ve stok geçmişi, planlı indirimler, canlı arama, vitrin, rol atama ve isteğe bağlı TOTP eklendi.

## Teklif, pazarlama ve işletim
Tek ürün için teklif PDF ve sipariş dönüşümü, yorum denetimi, destek, şifreli SMTP, sipariş bildirimleri, satış ve ziyaret raporları, CSV/XLSX/XML önizleme, XML yayınları ve kurulum sağlık kontrolü eklendi.

## Finans ve yönetim
Ayrı Çınar sunucusu için bağlantı testi, HTTPS entegrasyon testi, işlem bazlı izinler, adres defteri, özel fatura, dekont sürüm kontrolü, sistem paneli, yedekleme, kupon kapsamları ve izinli hatırlatmalar eklendi.

## Lojistik ve satış
Kg ve bölge bazlı kargo, zorunlu nakliye teklifi, manuel sipariş taslağı, teknik özellik karşılaştırması, stok bildirimi, dosya önizlemesi ve yükleme ilerlemesi eklendi.

## İçerik ve raporlar
Kategori ve marka düzenleme, kategori döngüsü kontrolü, aksesuar bağlantıları, teknik alan şablonları, rehber konuları, içerik görünürlüğü ve tarih aralıklı grafikler eklendi.

- Çok kalemli kurumsal teklif, PDF, sepet ve sipariş desteği eklendi.
- SKU listesi ile önizlemeli fiyat ve stok düzenlemesi eklendi. Eşzamanlı stok değişimi sınandı.

## Güvenlik ve mağaza yönetimi
- Tek kullanımlık kurtarma kodları, menü düzeni ve izinli GA4 veya GTM yükleme eklendi.
- GD ile WebP dönüşümü, toplu kategori, SEO ve yayın işlemleri eklendi.
- İlçe bazlı teslimat, paket kuponları, kupon birleştirme, alıcı grupları ve e-posta şablonları genişletildi.
- Panelden ayrı boş hedefe doğrulamalı geri yükleme eklendi.
- Kod girmeden en yüksek uygun kampanyayı seçme, paket kapsamı ve mobil bağlantı sıralaması eklendi.

- Hazır ZIP kurulumu, özel yorum fotoğrafları, güncel yorum onayı, gerçek puan şeması ve reddedilen dekont geçmişi eklendi.
- Plesk için otomatik veritabanı, kullanıcı ve rastgele parola oluşturma eklendi.
- Eski MySQL zaman damgası ayarlarında bildirim ve sepet tablolarının kurulumunu ve kesilen migration işleminin devamını düzelt.

## Arayüz ve posta
Giriş, takip, kategori ve yönetim ekranları sadeleştirildi. Rutin yönetim işlemlerinde tekrar parola istemi kaldırıldı. SMTP kurulum komutu ve tekli veya toplu şablon testi eklendi.

Yerel SMTP için 587 STARTTLS, sertifika adı seçenekleri ve ayrıntılı bağlantı tanısı eklendi. Kurulum SMTP 235 onayını bekler.

## Ürün girişi, üyelik ve arama
Ürün formuna hızlı marka kaydı, e-postaya tek kullanımlık doğrulama kodu, parola değişikliği bildirimi ve yönetilebilir ana sayfa SEO alanları eklendi. Kategori metinleri, satın alma rehberleri, sayfalama bağlantıları ve yapılandırılmış veriler güncellendi.

## Kurumsal içerikler
Firma ve güvenli ödeme sayfaları, üç rehber, dokuz hukuki ve ticari taslak, yayın komutu ve siparişe özel belge kopyaları eklendi.

## 25 Aralık 2026 kataloğu
Altı jeneratör ve altı kompresör için kaynaklı fiyat verileri, teknik çizimler ve mükerrerleri atlayan teklif kataloğu komutu eklendi.

Teklifli ürün kartlarında görünen yanlış stok bilgisi ve Blade metni düzeltildi.

Ürün detayında teknik tablo, teklif ve yorum bölümleri ayrıldı. Yıldızla puanlama ve fotoğraf seçimi eklendi.
- Mobil mağaza menüsü, arama, sepet ve ürün işlem düğmeleri yenilendi.
- Boş listeler ve mağaza ile paneldeki işlem bağlantıları mobil uyumlu düğmelerle düzenlendi.
- Ortak buton renkleri yumuşatıldı. Sepette ürün satırı, adet işlemleri, teslimat, kupon ve ödeme düzeni yenilendi.

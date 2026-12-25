# Hicret Endüstri geliştirme ve kabul durumu

Şartname ana kapsamdır. Aşağıdaki özet tüm kabul maddelerinin tamamlandığı anlamına gelmez.

## Test Edildi
- PHP 8.4 ve MariaDB ile boş şemada 20 migration, Vite üretim derlemesi ve önbellekli HTTP kontrolleri.
- Yetkisiz erişim, TOTP, ayrı bot için yerel HTTPS, izinli hesap, süre aşımı ve yinelenen onayın reddi.
- Ürün, teknik özellik, stok, dosya aktarımı, kupon sınırları, sepet, sipariş, dekont, ödeme, teslimat, iade, teklif ve PDF. Ayrıntılar docs/TESTING.md dosyasındadır.
- Cloud ortamında ayrı veritabanında yedek, geri yükleme ve yerel Git ile güncelleme denemesi.

## Tamamlandı
- Laravel proje yapısı, başlangıç kategorileri, ortam örneği, GitHub kaynakları ve Çınar için ayrı bağlantı paketi.

## Devam Ediyor
1. Rol atama, izinler, TOTP ve parola yönetimi var. Güvenlik kurtarma ve kapsamlı rol denetimi sürüyor.
2. Yönetilebilir bannerlar, bölüm sırası, logo alanları ve mobil menü var. Header, footer ve menülerin tam düzenlenmesi eksik.
3–4. SKU, varyasyon grubu, stok, teknik filtre, canlı arama, karşılaştırma ve favoriler var. Aksesuarlar ve kategoriye özel alan şablonları eklendi. Görsel optimizasyonu eksik.
5. Ödeme, stok rezervasyonu, durum geçmişi, dekont ve manuel ödeme doğrulaması var. Yoğun eşzamanlı sipariş ve geciken ödeme senaryoları için genişletilmiş testler gerekli.
6. Çok kalemli teklif, PDF, adresler, destek, fatura, iadeler ve ağırlık bazlı nakliye var. İleri teslimat bölge kuralları eksik.
7. Kupon kapsamı, ürün kampanyası, izinli iletişim ve hatırlatıcı mevcut. Kupon birleştirme, paket kampanyası, tüm e-posta şablonları ve gelişmiş segmentler eksik.
8. Kurumsal sayfalar, ürün şeması, yönlendirmeler, sitemap, Merchant XML ve günlük oturum kaydı var. Rehber konuları ve içerik SEO yönetimi eklendi. Harici analitik entegrasyonları eksik.
9. Dosya içe ve dışa aktarımı, raporlar, sistem ve yedekleme paneli var. Tarih aralıklı grafikler eklendi. SKU listesiyle fiyat ve stok düzenleme eklendi. Toplu kategori, SEO, yayın durumu ve panelden geri yükleme eksik.

## Bekliyor
10. Plesk aboneliği, DNS, HTTPS, gerçek SMTP, ayrı Çınar sunucusu ve finans grubu bağlantısı. Firma tarafından doğrulanmış ürünler, hesaplar, iletişim bilgileri, satış ve hukuk metinleri gerekli. Canlı kabul öncesi güvenlik, performans, tarayıcı ve fonksiyon matrisinin bütünü doğrulanmalı.

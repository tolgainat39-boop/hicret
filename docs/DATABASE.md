settings satır 1 aktif banka kimliğini taşır. switches talep ve onay veren kullanıcıları, audit yönetici işlemlerini tutar. categories kendi üst kategorisine, products kategoriye, orders bankaya bağlıdır. Sipariş kalemleri JSON, fiyatlar kuruş olarak saklanır.

orders.details teslimat, fatura ve onaylı metinlerin anlık kopyasını içerir. access şifreli takip anahtarıdır. APP_KEY yedeğini güvenli saklayın. order_events ve stock_movements işlem geçmişini tutar. İl ve ilçe listesi resources/locations.json içinde turkiyeapi.dev/api/v1/provinces kaynağından alınmıştır.

Ürün family alanı marka içinde varyasyonları gruplar. specs, photos ve prices ürün kimliğine bağlıdır. inquiries doğrulandıktan sonra order_id ile siparişe bağlanır. reviews tablosu her ürün ve kullanıcı için tek kayıt tutar. visits günlük anahtarla güncellenir. baskets için oturum referansı kullanılır. Geçici kayıtlar scheduler ile temizlenir.

inquiries.lines teklif hazırlanırken ürün, SKU, varyasyon, KDV, miktar ve birim fiyat bilgilerini JSON olarak saklar. Eski tek kalemli kayıtları Offer::lines okur.

recovery_codes yalnız kod özetlerini tutar. settings.navigation ve settings.measurement vitrin içindir. coupons.bundle ve combinable paket ve birleştirmeyi, order_coupons sipariş başına kullanılan kodları, shipping.districts ilçeleri saklar. campaigns.segment ve kind alıcı grubu ve şablonu seçer. backups.manifest ile restore_state doğrulama ve geri yükleme durumudur.
coupons.automatic alanı manuel kuponları kodsuz kampanyalardan ayırır.

reviews.photo özel disk yolunu, revision moderasyon sürümünü tutar. rejected_receipts geçmiş dekontları order_id ile bağlar.

İletişim migration dosyası, MySQL kısmi DDL işlemlerinden sonra var olan sütunları, tabloları ve özelleştirilmiş şablonları koruyarak devam eder. Zorunlu zaman alanları açık CURRENT_TIMESTAMP varsayılanı kullanır.

settings.home_title ve settings.home_meta isteğe bağlıdır. 2026_01_23 tarihli geçişler boş kategori açıklamalarını ve iki satın alma rehberini ekler. Mevcut rehberler başlık ve adres üzerinden korunur.

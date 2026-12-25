Ayrı test ortamında .env ve APP_KEY hazırlayın. php artisan test bellek içi SQLite gerektirir. npm run build, node --check hicret-cinar.cjs ve composer audit --locked çalıştırın. Testler gerçek mesaj göndermez. Yayın öncesi ayrı bir finans grubunda ve Plesk test aboneliğinde doğrulayın.
Bot mesaj ayrıştırma testi için node --test tests/cinar.test.cjs çalıştırın.

Cloud ortamında PHP 8.4 ile boş MariaDB şemasına kurulum, yerel Git kaynağından güncelleme, yedek sağlama toplamı ve ayrı veritabanına geri yükleme sınandı. Gerçek Plesk aboneliği, SMTP teslimatı ve WhatsApp cihazı doğrulanmadı. Test verilerini kesinlikle canlı mağazada kullanmayın.

bash tests/cinar-integration.sh bağımsız SQLite dosyası, geçici HTTPS sertifikası ve simüle edilmiş WhatsApp istemcisiyle Çınar modülünü gerçek Laravel API üzerinde sınar. PHP 8.4, SQLite, Node 22+, OpenSSL ve boş 18967 yerel portunu kullanır. Gerçek gruba mesaj göndermez.

Son yerel doğrulama 20 PHP testi ve 268 doğrulama içerdi. 390 piksel Chromium akışında test ürünüyle sepet, Tokat ilçe seçimi, sipariş, IBAN kopyalama, WebP dekont, giriş ve yönetim sayfaları kontrol edildi. Son temiz kurulumda install.sh update ile etkileşimli yönetici oluşturma atlandı. Bu kip mevcut kurulumu güncellemek içindir. Gerçek ilk kurulumda bash install.sh kullanın. Web güvenlik incelemesi ve canlı kabul testleri tamamlanmış sayılmaz.

MariaDB üzerinde aynı son ürün için ayrı oturumlarla iki PHP sürecine eşzamanlı sipariş gönderildi. Bir sipariş kaydedildi, ikinci istek 422 aldı ve stok sıfır kaldı. Bu kontrol yüksek yük testini kapsamaz.

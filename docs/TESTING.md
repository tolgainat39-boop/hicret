Ayrı test ortamında .env ve APP_KEY hazırlayın. php artisan test bellek içi SQLite gerektirir. npm run build, node --check hicret-cinar.cjs ve composer audit --locked çalıştırın. Testler gerçek mesaj göndermez. Yayın öncesi ayrı bir finans grubunda ve Plesk test aboneliğinde doğrulayın.
Bot mesaj ayrıştırma testi için node --test tests/cinar.test.cjs çalıştırın.

Cloud ortamında PHP 8.4 ile boş MariaDB şemasına kurulum, yerel Git kaynağından güncelleme, yedek sağlama toplamı ve ayrı veritabanına geri yükleme sınandı. Gerçek Plesk aboneliği, SMTP teslimatı ve WhatsApp cihazı doğrulanmadı. Test verilerini kesinlikle canlı mağazada kullanmayın.

bash tests/cinar-integration.sh bağımsız SQLite dosyası, geçici HTTPS sertifikası ve simüle edilmiş WhatsApp istemcisiyle Çınar modülünü gerçek Laravel API üzerinde sınar. PHP 8.4, SQLite, Node 22+, OpenSSL ve boş 18967 yerel portunu kullanır. Gerçek gruba mesaj göndermez.

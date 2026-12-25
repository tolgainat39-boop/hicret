Ayrı test ortamında .env ve APP_KEY hazırlayın. php artisan test bellek içi SQLite gerektirir. npm run build, node --check hicret-cinar.cjs ve composer audit --locked çalıştırın. Testler gerçek mesaj göndermez. Yayın öncesi ayrı bir finans grubunda ve Plesk test aboneliğinde doğrulayın.
Bot mesaj ayrıştırma testi için node --test tests/cinar.test.cjs çalıştırın.

Cloud ortamında PHP 8.4 ile boş MariaDB şemasına kurulum, yerel Git kaynağından güncelleme, yedek sağlama toplamı ve ayrı veritabanına geri yükleme sınandı. Gerçek Plesk aboneliği, SMTP teslimatı ve WhatsApp cihazı doğrulanmadı. Test verilerini kesinlikle canlı mağazada kullanmayın.

bash tests/cinar-integration.sh bağımsız SQLite dosyası, geçici HTTPS sertifikası ve simüle edilmiş WhatsApp istemcisiyle Çınar modülünü gerçek Laravel API üzerinde sınar. PHP 8.4, SQLite, Node 22+, OpenSSL ve boş 18967 yerel portunu kullanır. Gerçek gruba mesaj göndermez.

Son yerel doğrulama 23 PHP testi ve 398 doğrulama içerdi. 390 piksel Chromium akışında test ürünüyle sepet, Tokat ilçe seçimi, sipariş, IBAN kopyalama, WebP dekont, giriş ve yönetim sayfaları kontrol edildi. Son temiz kurulumda install.sh update ile etkileşimli yönetici oluşturma atlandı. Bu kip mevcut kurulumu güncellemek içindir. Gerçek ilk kurulumda bash install.sh kullanın. Web güvenlik incelemesi ve canlı kabul testleri tamamlanmış sayılmaz.

MariaDB üzerinde aynı son ürün için ayrı oturumlarla iki PHP sürecine eşzamanlı sipariş gönderildi. Bir sipariş kaydedildi, ikinci istek 422 aldı ve stok sıfır kaldı. Bu kontrol yüksek yük testini kapsamaz.

Son sürümde temiz MariaDB şemasında install.sh update çalıştırıldı ve son kampanya migration güncellemesiyle 25 migration doğrulandı. Beş ayrı PHP süreci tek ürüne aynı anda sipariş verdi. Bir istek başarılı oldu, dört istek 422 döndürdü. Yedek SQL ve dosya geri yükleme betiği boş hedefe çalıştı ve dolu hedefi reddetti. Panelden gerçek sunucu işçisiyle uçtan uca geri yükleme ayrıca doğrulanmalıdır.

Chromium ile 375, 768 ve 1440 pikselde altı sayfa ve kategori menüsü kontrol edildi. 390 pikselde test siparişi, IBAN kopyalama, WebP dekont, giriş ve panel akışı geçti. GA4 istekleri tarayıcıda yakalanıp durduruldu. İzin öncesi, sepet ve izin geri çekme sonrasında etiket çağrılmadı. Composer ve npm üretim bağımlılıkları denetiminde bilinen açık raporlanmadı.
Backup ve Restore işleri ayrıca Laravel üzerinden çağrıldı. Ayrı hedefte 25 migration ve 5 test siparişi doğrulandı. İkinci denemede aynı dolu hedefin reddi betik düzeyinde sınandı.

Son kontrol 23 test, 414 doğrulama. Hazır paket ayrı MariaDB üzerinde etkileşimli kurulum, 26 migration, ilk yönetici ve sağlık denetimi ile doğrulandı. PHP CLI yerel 8.4 sürümü kullanıldı.
bash tests/plesk-auto-db.sh komutunu normal kullanıcı olarak çalıştırın. Plesk CLI ve runuser taklit edilir. Kesinti, yeniden deneme, geçici parola temizliği ve mevcut ortamı koruma sınanır.

MariaDB üzerinde yalnız test oturumunda explicit_defaults_for_timestamp=0 ile eski sürümün alerts.created_at 1067 hatası tekrarlandı. Aynı yarım şemada güncel migration ile 26 kayıt tamamlandı. İkinci çalıştırmada bekleyen işlem kalmadı. PHP testleri 24 test ve 417 doğrulama ile geçti.

PanelExperienceTest her şablonu bellek içi posta taşıyıcısıyla sınar. Gerçek SMTP teslimi ayrıca doğrulanmalıdır.

CustomerJourneyTest bellek içi posta kutusunda kod, bağlantı, karşılama ve parola yenilemeyi sınar. Canlı teslimi ayrı bir test hesabıyla doğrulayın.

2026_01_24 geçişi ve hicret:icerik için SiteContentTest yayın onayı, taslak koruması, bağlantılar ve site haritasını denetler.

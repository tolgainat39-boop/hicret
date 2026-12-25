Plesk abonelik kullanıcısıyla /var/www/vhosts/hicretendustri.com/httpdocs içinde bash install.sh çalıştırın. Document root yalnızca public olmalı. PHP_BIN varsayılanı /opt/plesk/php/8.4/bin/php. Composer aynı PHP sürümüyle çalışmalıdır. İlk açılan editörde DB bilgileri, APP_URL ve CINAR_KEY değerlerini girin. APP_DEBUG kapalı kalmalı. HTTPS zorunludur. İlk yöneticiyi etkileşimli oluşturun. Kurulum çıktısındaki görevleri Plesk üzerinde tanımlayın.

Yedek için MYSQL_CNF değişkenine yalnız bu veritabanına yetkili [client] dosyasının mutlak yolunu, MYSQL_DATABASE değişkenine veritabanı adını verin. Dosya izni 0600 olmalı. BACKUP_DIR web kökü dışında şifreli depolama olmalı. bash backup.sh çıktısında .env ve dekontlar dahil hassas veriler vardır. bash update.sh yalnız temiz main dalında çalışır. Hata halinde bakım açık kalır. Geri dönüş için sağlama toplamlarını doğrulayın, arşivi ayrı dizine ve SQL verisini boş bir test veritabanına geri yükleyin. Bağlantıyı ve sürümü doğrulamadan canlı veriyi değiştirmeyin. Güncelleme hatasında önceki commit ayrık HEAD olarak geri yüklenir. Migration değişikliği varsa kontrol tamamlanana kadar bakım açık kalır. Şema otomatik geri alınmaz. Yeniden güncelleme öncesi düzeltilmiş main sürümüne geçin.

Çınar ayrı sunucudadır. [Bot adımlarını](../deploy/CINAR.md) yalnızca mağazanın HTTPS adresi hazır olunca uygulayın. Hicret için AVN anahtarı veya grubu kullanmayın.

Panelden yedek almak için BACKUP_DIR ve MYSQL_CNF değişkenlerini .env içinde de tanımlayın. Kuyrukta DB_QUEUE_RETRY_AFTER=1900 kullanın. Yedekleme görevi için PHP CLI exec/proc_open ve bash erişimini doğrulayın. Günlük iş varsayılan olarak kapalıdır. /panel/sistem üzerinden açıldığında İstanbul saatiyle 03.15’te çalışır. Saklama gününü boş bırakmak otomatik silmeyi kapatır. Süre girildiğinde yalnızca panelde kaydedilmiş, süreyi doldurmuş yedekler yeni bir başarılı yedekten sonra temizlenir.

## Ayrı ortama geri yükleme
PHP 8.4 CLI ve FPM için GD ve WebP desteğini açın. JPEG yönü için EXIF önerilir. Geri yükleme işçisi ayrıca Python 3.12+, flock, gzip, sha256sum ve MariaDB veya MySQL istemcisi kullanır.

RESTORE_DATABASE yalnız Hicret için ayrılmış boş bir veritabanı olmalıdır. RESTORE_CNF proje dışında 600 izinli ayrı bir istemci dosyasıdır. Yalnız hedef şemaya yetkili hesap kullanın. Canlı bağlantıyı burada kullanmayın. Ayarlar değişince yapılandırma önbelleğini ve worker sürecini yenileyin.

Süper yönetici /panel/sistem üzerinden yeni bir yedek oluşturur. Manifest özeti kayıtlı yedekte hedefi doğrulayıp geri yükleme talebi başlatır. Boş olmayan hedef reddedilir. İşçi SHA-256 doğrulaması yapar, normal dosyaları BACKUP_DIR altında özel recovered dizinine açar ve SQL dosyasını hedefe yükler. Sembolik bağlar taşınmaz. Hata durumunda kısmen yüklenmiş hedefi tekrar kullanmayın.

Kopyayı doğrudan çalıştırmayın. Dosyalarda kaynak ortamın .env bilgileri, veritabanında oturumlar ve bekleyen işler bulunabilir. Ağ erişimini kapatın, bağlantı ve gönderim ayarlarını değiştirin, oturum ve kuyruk kayıtlarını inceleyin. Canlıya geçiş ayrıca planlanır. Kopya ve hedef veritabanını saklama politikası kapsamında ayrıca yönetin.

2026_01_24 geçişi boş kurumsal sayfaları hazırlar, iletişim e-postası boşsa destek adresini ekler. Firma incelemesinden sonra php artisan hicret:icerik ile telefon ve iade taşıyıcısını girin. Onay yalnızca içeriği standart taslakla aynı olan sayfaları kapsar. Kişiselleştirilmiş taslakları panelde ayrı inceleyin. Sipariş alımının diğer koşulları banka onayı, satış ayarları ve stoktur.

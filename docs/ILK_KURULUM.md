# Hicret Endüstri ilk kurulum

## Plesk mağaza sunucusu

1. hicretendustri.com aboneliği, DNS, HTTPS sertifikası ve yalnız Hicret için boş MariaDB veritabanı ile ona özel kullanıcı tanımlayın. PHP 8.4 FPM seçin. PHP upload_max_filesize en az 10M ve post_max_size birden fazla görsel için yeterli olmalı. Nginx istek sınırını da kontrol edin.
2. Abonelik belge kökü httpdocs/public olmalı. Proje dosyaları httpdocs altında, .env ve storage bu public dizininin dışında kalır. Repo adresi https://github.com/tolgainat39-boop/hicret.git ve dal main. Git üzerinden güncellemek için Plesk Git veya abonelik kullanıcısıyla Git çalışma kopyası kullanın. Kaynak ZIP içindeki .git dizini bulunmaz.
3. PHP 8.4 için WebP destekli GD uzantısını CLI ve FPM üzerinde etkinleştirin. Composer 2, Node 22.12 veya daha yeni uyumlu LTS ve npm komutlarının abonelik kullanıcısı tarafından çalıştırılabildiğini doğrulayın. PHP_BIN varsayılanı /opt/plesk/php/8.4/bin/php. Proje kökünde bash install.sh çalıştırın. Düzenleyicide gerçek DB_DATABASE, DB_USERNAME, DB_PASSWORD ve APP_URL değerlerini girin. APP_KEY ilk kurulumda otomatik üretilir. APP_DEBUG=false korunmalıdır. CINAR_KEY ilk aşamada boş bırakılabilir.
4. İlk süper yöneticinin e-posta adresi ve parolası kurulum sırasında sorulur. /giris üzerinden giriş yapın ve /hesabim sayfasından doğrulama uygulamanızı bağlayın. Yeni bir kodla ikinci oturumda doğrulayın. Anahtarı güvenli yerde saklayın.
5. Her dakika PHP CLI ile artisan schedule:run çalıştırın. Queue worker için ayrı bir servis üzerinden artisan queue:work --tries=3 çalıştırın. Yedekleme kullanılıyorsa uzun süren işler nedeniyle iki worker çalıştırılması önerilir. Ayrıntılar DEPLOYMENT.md dosyasındadır.
6. Panelden firma iletişimini, SMTP sunucusunu ve test alıcısını doğrulayın. Yasal metinleri firma incelemesinden sonra yayımlayın. Gerçek ürün ve marka bilgilerini girin. Banka hesabı firmaya ait olmalıdır. İlk etkinleştirme de WhatsApp onayıyla yapılır.
7. Satış açmadan önce test amaçlı sipariş, dekont, ret, tekrar yükleme, onay, kargo ve iade akışlarını ayrı bir test ortamında sınayın. Statik dosyalar dışında storage, .env, .git ve yedeklere web üzerinden erişilememelidir.

## Çınar botunun bulunduğu ayrı sunucu

İkinci sunucuya yalnızca bot paketini aktarın. [Çınar adımlarını](../deploy/CINAR.md) kullanın. Mağazanın veritabanı parolası, APP_KEY değeri ve .env dosyası bot sunucusuna taşınmaz. Bot ile mağaza yalnızca Hicret için oluşturulan CINAR_KEY değerini paylaşır. Botun HTTPS isteği gönderebilmesi yeterlidir.

## Durum

Bu sürüm geliştirme ve kabul testleri içindir. Üretim onayı verilmemiştir. Eksiklerin kaydı TASKS.md içindedir.

## Hazır paketle SSH kurulumu

Hicret-Hazir.zip dosyasını aboneliğin ana klasörüne, web kökünün dışına koyun. Önceki httpdocs dizinine dokunmayın. Yeni hicret-app klasörüne abonelik kullanıcısı olarak açın ve bash plesk-install.sh çalıştırın. Bu pakette üretim bağımlılıkları ve Vite dosyaları hazırdır. İlk kurulum için sunucuda Composer veya Node gerekmez. PHP 8.4 CLI ile FPM eklentileri aynı olmalıdır. MySQL erişimi yalnız bu mağazanın yeni ve boş veritabanıyla sınırlı olmalıdır. Kurulum yarıda kalırsa aynı klasörde bash plesk-install.sh ile devam edin. Tamamlanmış kurulum yeniden başlatılmaz.

Kontrol başarılı olduktan sonra sadece hicretendustri.com için Plesk belge kökünü hicret-app/public yapın. İki zamanlanmış komutu abonelik kullanıcısı adına her dakika çalıştırın. Uzun kuyruk işleri için tek bir sürekli worker da kullanılabilir. Sertifika, PHP-FPM, storage bağlantısı ve /giris erişimini kontrol edin. Paket bir Git çalışma kopyası değildir. update.sh için Git tabanlı kurulum gerekir. ZIP dosyasını web kökünde tutmayın. Geri dönüş gerektiğinde eski belge köküne dönün. Yeni veritabanını silmeyin.

## Plesk üzerinden otomatik veritabanı
Git kurulumu derlendikten sonra deploy/plesk-auto-db.sh betiğinin doğrulanmış kopyasını root olarak çalıştırın. Yalnız hicretendustri.com aboneliğindeki hicret-app dizini ile yerel MySQL 3306 içindir. Plesk veritabanı kotası ve kullanıcı oluşturma izni gereklidir. Betik veritabanını ve ona bağlı kullanıcıyı Plesk CLI ile oluşturur. Parola PSA_PASSWORD ile iletilir. Hazırlık kesilirse /root/.hicretendustri-db-init altında yalnız root tarafından okunabilen geçici durum dosyaları ile aynı komutu tekrar çalıştırın. .env oluşturulduğunda geçici parola kaldırılır. Yönetici bilgileri terminalde ayrıca sorulur. Tamamlanmış kuruluma tekrar uygulanmaz.

Uygulama dizininde PHP 8.4 ile `php artisan hicret:posta` çalıştırın. deploy/mail-profile.json ile gelen hesap için posta parolasını gizli isteme yazın. Komut yerel Plesk üzerinde alan adı, mail alt alanı ve varsa sunucu adıyla 465/TLS ve 587/STARTTLS dener. Ardından profil alan adını DNS üzerinden sınar. SMTP kimlik doğrulaması reddedilirse durur. Sertifika denetimi açıktır. Başarılı bağlantıdan sonra ayar şifrelenir. /panel/bildirim?bolum=test üzerinden gerçek gönderimi ayrıca sınayın.

# Hicret Endüstri
[İki sunuculu ilk kurulum](docs/ILK_KURULUM.md) · [Geliştirme durumu](TASKS.md) · [Çınar sunucusu](deploy/CINAR.md)

Geliştirme sürümü. Canlı satışa hazır değildir. Kapsam TASKS.md dosyasındadır.

PHP 8.4, Composer 2, Node 22.12+, MariaDB ve HTTPS gerektirir. Plesk için [kurulum](docs/DEPLOYMENT.md), [WhatsApp](docs/PAYMENT_FLOW.md) ve [testler](docs/TESTING.md).

Yerelde .env.example dosyasını .env olarak kopyalayın. Ayrı veritabanı ve kullanıcı tanımlayın. Yerel HTTP için APP_URL ve SESSION_SECURE_COOKIE ayarlarını güncelleyin. composer install, php artisan key:generate, php artisan migrate, php artisan storage:link, php artisan hicret:admin, npm ci, npm run build ve php artisan serve komutlarını sırayla çalıştırın. Panel /panel yolundadır.

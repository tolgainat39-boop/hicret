php artisan route:list güncel listeyi verir. /panel oturum gerektirir. /api/cinar yalnız POST ve Bearer anahtarı kabul eder. /siparis/{token} gizli erişim bağlantısıdır.

/panel/isletme kupon, kargo ve yayın yönetimidir. /hesabim profil ve siparişleri, /takip e-postayla bağlantı kurtarmayı, /liste/favorites ve /liste/compare ürün listelerini açar.

/kategori/{slug}, /marka/{slug}, /sitemap.xml ve /merchant.xml herkese açıktır. /iletisim adresinden destek alınır. /talep/{token} bağlantısı gizlidir. Teklifte PDF için ?pdf=1 kullanılır.

POST /panel/bildirim/deneme tek şablonu test eder. Yalnızca süper yönetici erişebilir. Beş dakikada 45 istek sınırı vardır.

POST /dogrula oturum açmış kullanıcıya kod ve doğrulama bağlantısı gönderir. POST /dogrula/kod on dakikada beş denemeyle sınırlıdır.

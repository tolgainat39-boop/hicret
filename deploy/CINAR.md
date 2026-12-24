# Çınar sunucusu

Bu iki dosya mevcut whatsapp-web.js istemcisinin yanına kurulur. Hicret için ayrı Node süreci, WhatsApp hesabı veya MariaDB bağlantısı gerekmez. AVN dosyalarını, anahtarını ve grup tanımını koruyun.

1. Önce alan adının HTTPS üzerinden çalıştığını doğrulayın. Bot sunucusundan mağazaya giden 443 bağlantısı yeterlidir. Bot sunucusuna yeni bir port açılmaz.
2. Hicret sunucusunda yalnız bu entegrasyon için 32 bayt rastgele anahtar oluşturun. Çıktıyı sohbet veya Git yerine güvenli kanalla taşıyın. Mağazanın .env dosyasına CINAR_KEY olarak yazıp Laravel yapılandırma önbelleğini yenileyin. Anahtarı botta .hicret-key dosyasına koyun. Dosya sahibi Çınar servis kullanıcısı, izin 0600 olmalı.
3. Hicret arşivindeki hicret-cinar.cjs ve check-cinar.cjs dosyalarını mevcut botun index.js dosyasının yanına alın. Node 22 LTS ve WhatsApp LID çözümlemesi destekleyen whatsapp-web.js kullanın. Servis ortamında HICRET_URL=https://hicretendustri.com tanımlayın. Elle kontrol için aynı ortamda aşağıdaki komutu kullanın.

        node check-cinar.cjs

4. Bağlantı başarılı olunca mevcut index.js dosyasını yedekleyin. İstemci oluşturulduktan sonra ve initialize çağrısından önce, mevcut AVN satırını değiştirmeden bir kez aşağıdaki satırı ekleyin. client yerine mevcut istemcinin değişken adını kullanın.

        require('./hicret-cinar.cjs')(client)

5. node --check index.js ile doğrulayın. Mevcut botun yeniden başlatılması diğer dinleyicileri de kısa süre keser. Planlı zamanda yalnız ilgili bot servisini yeniden başlatın. Geri almak için Hicret yükleme satırını kaldırıp servisi yeniden başlatın.
6. Hicret için AVN’den farklı bir finans grubu kullanın. Grup üyeleri bot hariç panelde tanımlı olmalıdır. İzinli bir kişi !hicret grup yazar. Çıkan kimliği Hicret yönetiminde kaydedin. 15 saniye sonra !hicret durum ile doğrulayın.
7. Doğrulanmış şirket IBAN’ını gruba yazın. Yetkili kişi botun talep mesajını yanıtlayıp beş dakika içinde Onay yazar. Talebi açan da onaylayabilir. Panelde etkin hesabı ve işlem günlüğünü kontrol edin. Hicret gelen dekontları WhatsApp'a iletmez.

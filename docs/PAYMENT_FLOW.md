Çınar için AVN’den ayrı bir grup ve ayrı 32 bayt rastgele anahtar kullanın. openssl rand -hex 32 ile üretilen aynı değeri Laravel CINAR_KEY ve bot yanında 0600 izinli .hicret-key dosyasına girin. php artisan config:cache çalıştırın. Mevcut whatsapp-web.js istemcisinde HICRET_URL=https://hicretendustri.com tanımlayın. hicret-cinar.cjs dosyasını bot yanına alın ve initialize öncesi require('./hicret-cinar.cjs')(client) çağırın. LID çözümleme desteği gerekir.

Panelde yetkililerin numaralarını ülke koduyla başında + olmadan girin. Grup üyeleri bot hariç tamamıyla yetkili olmalı. Yetkili kişi !hicret grup komutunu gönderir. Kimliği panelde kaydedin ve 15 saniye sonra !hicret durum komutuyla sınayın. Banka hesabının firmaya ait olduğunu kontrol edip ekleyin. Grupta yalnız IBAN gönderin. Botun mesajına 5 dakika içinde Onay yazarak yanıt verin. AVN gibi talebi açan kişi de onaylayabilir. Her yeni geçerli talep öncekini kapatır. Bot anahtarı ve WhatsApp oturumu finans yetkisi taşır.

Mevcut siparişin hesap kimliği değişmez. İzni kaldırılan hesap gizlenir. Dekont yalnızca inceleme başlatır. Banka hareketini kontrol eden yetkili onay veya ret verir.

İki yasal metin de firma tarafından hazırlanıp yayımlandığında sepet siparişe açılır. Fiyatlar, kupon, kargo ve metinler transaction içinde tekrar doğrulanır. Ödeme onayından sonra hazırlık ve teslimat ilerletilir. Bekleyen siparişin iptali veya iade tamamlanması stoğu geri verir. Bildirim için SMTP ve queue worker kurun. Log sürücüsünde sipariş e-postası gönderilmez.

Reddedilen dekont değiştirildiğinde önceki dosya siparişe bağlı rejected_receipts kaydında kalır. Yalnız ödeme yetkisiyle erişilebilir. Önceki dosyanın onay sürümü yeni dosya için kullanılamaz.

Sipariş sırasında satış metinlerinin firma bilgileri dahil kopyası orders.details içinde tutulur. Bu kopyalar ilk ödeme bekleniyor bildiriminde ve özel takip sayfasında gösterilir.

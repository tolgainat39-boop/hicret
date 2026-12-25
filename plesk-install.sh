#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")"
if (( EUID == 0 )); then echo "Abonelik sistem kullanıcısıyla çalıştırın."; exit 1; fi
PHP_BIN=$(printenv PHP_BIN || echo /opt/plesk/php/8.4/bin/php)
[[ -x "$PHP_BIN" ]] || { echo 'Plesk PHP 8.4 bulunamadı.'; exit 1; }
umask 027
test -f vendor/autoload.php && test -s public/build/manifest.json || { echo 'Hazır kurulum ZIP paketini kullanın.'; exit 1; }
mkdir -p storage/app/{private,public} storage/framework/{cache/data,sessions,views} storage/logs bootstrap/cache
"$PHP_BIN" deploy/prepare.php
artisan(){ "$PHP_BIN" artisan "$@"; }
if [[ ! -f .env ]]; then
    read -rp 'Veritabanı sunucusu [127.0.0.1]: ' host
    read -rp 'MySQL portu [3306]: ' port
    read -rp 'Yeni ve boş veritabanı adı: ' database
    read -rp 'Veritabanı kullanıcısı: ' dbuser
    read -rsp 'Veritabanı parolası: ' dbpass
    echo
    printf '%s\n' "$host" "$port" "$database" "$dbuser" "$dbpass" | "$PHP_BIN" deploy/prepare.php create
    unset dbpass
elif [[ ! -f .hicret-installing ]]; then
    echo 'Mevcut .env bulundu. İlk kurulum durduruldu.'
    exit 1
fi
artisan config:clear
artisan package:discover
artisan migrate --force
if [[ ! -L public/storage ]]; then artisan storage:link; fi
test "$(realpath public/storage)" = "$(realpath storage/app/public)"
chmod 755 public storage storage/app storage/app/public
artisan optimize
artisan hicret:health
artisan hicret:admin
rm -f .hicret-installing
echo "Kurulum tamamlandı. Belge kökü $PWD/public"
echo "Zamanlanmış görevler (her dakika)"
echo "$PHP_BIN $PWD/artisan schedule:run"
echo "$PHP_BIN $PWD/artisan queue:work --stop-when-empty --max-time=50 --tries=3"

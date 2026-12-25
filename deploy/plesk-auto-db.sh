#!/usr/bin/env bash
set +x
set -euo pipefail
umask 077
fail() { echo "$*" >&2; exit 1; }
(( EUID == 0 )) || fail "Plesk root oturumu gerekli."
domain=hicretendustri.com
info=$(plesk db -Ne "SELECT s.login,s.home FROM domains d JOIN hosting h ON h.dom_id=d.id JOIN sys_users s ON s.id=h.sys_user_id WHERE d.name='hicretendustri.com'")
read -r owner home <<< "$info"
[[ -n "$owner" && "$home" == /* && $(id -u "$owner") -gt 0 ]] || fail "Abonelik bulunamadı."
app="$home/hicret-app"
[[ -d "$app" && ! -L "$app" && $(stat -c %U "$app") == "$owner" ]] || fail "Uygulama dizini doğrulanamadı."
cd "$app"
as_owner() { runuser -u "$owner" -- "$@"; }
php=/opt/plesk/php/8.4/bin/php
[[ -s public/build/manifest.json && -f vendor/autoload.php ]] || fail "Önce proje derlenmeli."
as_owner "$php" deploy/prepare.php
state=/root/.hicretendustri-db-init
mkdir -p -m 700 "$state"
exec 9>"$state/lock"
flock -n 9 || fail "Kurulum zaten çalışıyor."
if [[ ! -e .env && ! -L .env ]]; then
    if [[ ! -s "$state/credentials" ]]; then
        suffix=$(openssl rand -hex 5)
        secret=$(openssl rand -hex 24)
        printf 'he_%s hu_%s Aa9!%s\n' "$suffix" "$suffix" "$secret" >"$state/credentials"
        unset secret
    fi
    read -r db login pass <"$state/credentials"
    if [[ ! -f "$state/db" ]]; then
        plesk bin database --create "$db" -domain "$domain" -type mysql
        touch "$state/db"
    fi
    if [[ ! -f "$state/user" ]]; then
        PSA_PASSWORD="$pass" plesk bin database --create-dbuser "$login" -passwd '' -domain "$domain" -server localhost:3306 -database "$db"
        touch "$state/user"
    fi
    printf '%s\n' 127.0.0.1 3306 "$db" "$login" "$pass" | as_owner "$php" deploy/prepare.php create
    unset pass
    echo "Veritabanı ve kullanıcı oluşturuldu. Bağlantı doğrulandı."
elif [[ ! -f .hicret-installing || -L .env ]]; then
    fail "Mevcut .env korunuyor. Kurulum durduruldu."
fi
[[ -s .env && -f .hicret-installing ]] || fail "Ortam dosyası hazırlanamadı."
rm -f "$state/credentials" "$state/db" "$state/user"
as_owner bash plesk-install.sh

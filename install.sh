#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")"
PHP_BIN=${PHP_BIN:-/opt/plesk/php/8.4/bin/php}
export PATH="$(dirname "$PHP_BIN"):$PATH"
"$PHP_BIN" -r 'if(PHP_MAJOR_VERSION!==8 || PHP_MINOR_VERSION!==4) exit(1); if(!function_exists("imagewebp")){echo "GD WebP desteği gerekli\n";exit(1);} foreach(["gd","bcmath","pdo_mysql","mbstring","openssl","fileinfo","xml","dom","curl","xmlwriter","xmlreader","simplexml","iconv","zip"] as $e) if(!extension_loaded($e)){echo "Eksik: $e\n";exit(1);}'
command -v composer
command -v npm
command -v node
node -e 'const [major,minor]=process.versions.node.split(".").map(Number);if(major<22||(major===22&&minor<12))process.exit(1)'
if [[ ! -f .env ]]; then
  install -m 600 .env.example .env
  "${EDITOR:-vi}" .env
fi
chmod 600 .env
test -s .env
grep -Eq '^APP_DEBUG=(false|0)$' .env || { echo 'APP_DEBUG=false gerekli'; exit 1; }
mkdir -p storage/app/{private,public} storage/framework/{cache/data,sessions,views} storage/logs bootstrap/cache
composer install --no-dev --optimize-autoloader --no-interaction
artisan(){ "$PHP_BIN" artisan "$@"; }
artisan config:clear
artisan route:clear
artisan view:clear
if grep -qx 'APP_KEY=' .env; then artisan key:generate --force; fi
npm ci --include=dev
npm run build
artisan migrate --force
if [[ ! -L public/storage ]]; then artisan storage:link; fi
test "$(realpath public/storage)" = "$(realpath storage/app/public)"
chmod -R u+rwX storage bootstrap/cache
if [[ ${1:-} != update ]]; then artisan hicret:admin; fi
artisan optimize
artisan migrate:status
artisan hicret:health
artisan queue:restart
echo "Plesk kökü $PWD/public. Her dakika $PHP_BIN $PWD/artisan schedule:run ve sürekli $PHP_BIN $PWD/artisan queue:work çalıştırın."

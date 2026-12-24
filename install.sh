#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")"
PHP_BIN=${PHP_BIN:-/opt/plesk/php/8.4/bin/php}
export PATH="$(dirname "$PHP_BIN"):$PATH"
"$PHP_BIN" -r 'if(PHP_MAJOR_VERSION!==8 || PHP_MINOR_VERSION!==4) exit(1); foreach(["bcmath","pdo_mysql","mbstring","openssl","fileinfo","xml","dom","curl"] as $e) if(!extension_loaded($e)){echo "Eksik: $e\n";exit(1);}'
command -v composer npm
node -e 'if(+process.versions.node.split(".")[0]<22)process.exit(1)'
if [[ ! -f .env ]]; then
  install -m 600 .env.example .env
  "${EDITOR:-vi}" .env
fi
chmod 600 .env
composer install --no-dev --optimize-autoloader --no-interaction
artisan(){ "$PHP_BIN" artisan "$@"; }
artisan config:clear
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
artisan queue:restart
echo "Plesk kökü $PWD/public. Her dakika $PHP_BIN $PWD/artisan schedule:run ve sürekli $PHP_BIN $PWD/artisan queue:work çalıştırın."

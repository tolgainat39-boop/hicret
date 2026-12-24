#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")"
test -z "$(git status --porcelain)"
test "$(git branch --show-current)" = main
test ! -e storage/framework/down
git fetch origin main
git merge-base --is-ancestor HEAD origin/main
before=$(git rev-parse HEAD)
target=$(git rev-parse origin/main)
PHP_BIN=${PHP_BIN:-/opt/plesk/php/8.4/bin/php}
export PATH="$(dirname "$PHP_BIN"):$PATH"
"$PHP_BIN" artisan hicret:health
bash backup.sh
"$PHP_BIN" artisan down
recover_update() {
  trap - ERR
  echo "Güncelleme başarısız. Önceki kod sürümü $before geri yükleniyor." >&2
  git switch --detach "$before"
  composer install --no-dev --optimize-autoloader --no-interaction
  npm ci --include=dev
  npm run build
  "$PHP_BIN" artisan config:clear
  "$PHP_BIN" artisan optimize
  "$PHP_BIN" artisan hicret:health
  if git diff --quiet "$before" "$target" -- database/migrations; then
    "$PHP_BIN" artisan queue:restart
    "$PHP_BIN" artisan up
  else
    echo 'Şema değişikliği var. Veri uyumluluğu incelenene kadar bakım açık.' >&2
  fi
  exit 1
}
trap recover_update ERR
git merge --ff-only "$target"
bash install.sh update
"$PHP_BIN" artisan up

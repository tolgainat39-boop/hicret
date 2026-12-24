#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")"
test -z "$(git status --porcelain)"
test "$(git branch --show-current)" = main
git fetch origin main
git merge-base --is-ancestor HEAD origin/main
bash backup.sh
before=$(git rev-parse HEAD)
PHP_BIN=${PHP_BIN:-/opt/plesk/php/8.4/bin/php}
"$PHP_BIN" artisan down
trap 'echo "Güncelleme durdu. Bakım açık. Önceki sürüm $before. Veritabanı uyumluluğunu inceleyin." >&2' ERR
git merge --ff-only origin/main
bash install.sh update
"$PHP_BIN" artisan up

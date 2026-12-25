#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")"
umask 077
dir=${BACKUP_DIR:-"$HOME/hicret-backups"}
case "$(realpath -m "$dir")/" in "$PWD/"*) exit 1;; esac
mkdir -p "$dir"
out=$(mktemp -d "$dir/$(date +%Y%m%d-%H%M%S)-XXXX")
dump=$(command -v mariadb-dump || command -v mysqldump)
"$dump" --defaults-extra-file="${MYSQL_CNF:?MYSQL_CNF gerekli}" --skip-add-drop-table --single-transaction --quick "${MYSQL_DATABASE:?MYSQL_DATABASE gerekli}" | gzip > "$out/data.sql.gz"
gzip -t "$out/data.sql.gz"
tar --exclude=.git --exclude=vendor --exclude=node_modules --exclude=storage/framework --exclude=storage/logs -czf "$out/site.tar.gz" .
sha256sum "$out"/*.gz > "$out/checksums"
echo "$out"

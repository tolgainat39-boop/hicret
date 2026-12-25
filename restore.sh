#!/usr/bin/env bash
set -euo pipefail
umask 077
cd "$(dirname "$0")"
root=$(realpath -e "$BACKUP_DIR")
case "$root/" in "$PWD/"*|/) exit 1;; esac
[[ "$FOLDER" =~ ^[0-9]{8}-[0-9]{6}-[[:alnum:]]{4}$ ]]
src="$root/$FOLDER"
[[ $(realpath -e "$src") == "$src" ]]
[[ "$RESTORE_DATABASE" =~ ^[A-Za-z0-9_]+$ && "$RESTORE_DATABASE" != "$MYSQL_DATABASE" ]]
[[ -f "$RESTORE_CNF" && $(stat -Lc %a "$RESTORE_CNF") =~ ^[46]00$ ]]
exec 9>"$root/.restore.lock"
flock -n 9
for f in site.tar.gz data.sql.gz checksums; do [[ -f "$src/$f" && ! -L "$src/$f" ]]; done
[[ $(sha256sum "$src/checksums"|cut -d' ' -f1) == "$MANIFEST" ]]
sha256sum "$src/data.sql.gz" "$src/site.tar.gz" | cmp - "$src/checksums"
client=$(command -v mariadb || command -v mysql)
restore_client() { "$client" --defaults-file="$RESTORE_CNF" --batch --skip-column-names "$RESTORE_DATABASE" "$@"; }
[[ $(restore_client -e 'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE()') == 0 ]]
dest=$(mktemp -d "$root/recovered-$FOLDER-XXXX")
python3 - "$src/site.tar.gz" "$dest" <<'PY'
import sys,tarfile
with tarfile.open(sys.argv[1],'r:gz') as archive:
    for member in archive:
        if member.isfile() or member.isdir():
            archive.extract(member,sys.argv[2],filter='data')
PY
[[ -f "$dest/artisan" && -f "$dest/composer.json" ]]
gzip -dc "$src/data.sql.gz" | restore_client --binary-mode --local-infile=0
[[ $(restore_client -e 'SELECT count(*) FROM settings WHERE id=1') == 1 ]]
basename "$dest"

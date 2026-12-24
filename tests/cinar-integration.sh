#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
umask 077
dir=$(mktemp -d)
export APP_ENV=testing APP_DEBUG=false APP_KEY="base64:$(openssl rand -base64 32)" DB_CONNECTION=sqlite DB_DATABASE="$dir/test.sqlite" DB_URL='' SESSION_DRIVER=array CACHE_STORE=array QUEUE_CONNECTION=sync MAIL_MAILER=array CINAR_KEY="$(openssl rand -hex 32)" NODE_EXTRA_CA_CERTS="$dir/cert.pem"
export APP_CONFIG_CACHE="$dir/config.php" APP_ROUTES_CACHE="$dir/routes.php"
touch "$DB_DATABASE"
cp hicret-cinar.cjs deploy/check-cinar.cjs "$dir/"
printf %s "$CINAR_KEY" > "$dir/.hicret-key"
openssl req -x509 -newkey rsa:2048 -nodes -keyout "$dir/key.pem" -out "$dir/cert.pem" -days 1 -subj '/CN=localhost' -addext 'subjectAltName=IP:127.0.0.1' 2>/dev/null
php artisan migrate --force >/dev/null
php <<'PHP'
<?php
$db=new PDO('sqlite:'.getenv('DB_DATABASE'));
$db->exec("UPDATE settings SET chat='123456@g.us'");
$db->exec("INSERT INTO users(name,email,password,role,phone) VALUES('Test','test@example.org','disabled','Süper Yönetici','905550000002')");
$db->exec("INSERT INTO banks(bank,holder,iban,approved) VALUES('Test','Test','TR330006100519786457841326',1)");
PHP
export CINAR_TEST_DIR="$dir"
php -S 127.0.0.1:18967 -t public >"$dir/server.log" 2>&1 &
pid=$!
cleanup_cinar_test(){
  kill "$pid" 2>/dev/null || true
  for name in test.sqlite .hicret-key key.pem cert.pem server.log hicret-cinar.cjs check-cinar.cjs; do
    unlink "$dir/$name"
  done
  rmdir "$dir"
}
trap cleanup_cinar_test EXIT
sleep 1
kill -0 "$pid"
node tests/cinar-integration.cjs
php -r '$db=new PDO("sqlite:".getenv("DB_DATABASE")); if($db->query("SELECT bank_id FROM settings")->fetchColumn()!=1)exit(1);'

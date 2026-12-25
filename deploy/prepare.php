<?php

if (PHP_SAPI !== 'cli') {
    exit;
}
require dirname(__DIR__).'/vendor/autoload.php';
function stopInstall(string $message): never
{
    fwrite(STDERR, $message.PHP_EOL);
    exit(1);
}
if (PHP_MAJOR_VERSION !== 8 || PHP_MINOR_VERSION !== 4) {
    stopInstall('PHP 8.4 gerekli.');
}
foreach (['bcmath', 'pdo_mysql', 'mbstring', 'openssl', 'fileinfo', 'xml', 'dom', 'curl', 'xmlwriter', 'xmlreader', 'simplexml', 'iconv', 'zip', 'gd'] as $ext) {
    if (! extension_loaded($ext)) {
        stopInstall("PHP eklentisi eksik · $ext");
    }
}
if (! function_exists('imagewebp')) {
    stopInstall('GD WebP desteği gerekli.');
}
if (($argv[1] ?? '') !== 'create') {
    exit;
}
if (file_exists('.env') || is_link('.env')) {
    stopInstall('Mevcut ortam dosyası korunuyor.');
}
[$host,$port,$database,$username,$password] = array_map(fn () => rtrim((string) fgets(STDIN), "\r\n"), range(1, 5));
$host = $host ?: '127.0.0.1';
$port = $port ?: '3306';
if (! preg_match('/^[a-zA-Z0-9._-]+$/D', $host) || ! ctype_digit($port) || (int) $port < 1 || (int) $port > 65535 || ! preg_match('/^[A-Za-z0-9_-]+$/D', $database) || trim($username) === '' || $password === '') {
    stopInstall('Bağlantı bilgilerini kontrol edin.');
}
try {
    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$database;charset=utf8mb4", $username, $password);
    if ($pdo->query('SHOW TABLES')->fetchColumn() !== false) {
        stopInstall('Veritabanı boş değil. Hicret için yeni bir veritabanı seçin.');
    }
} catch (Throwable) {
    stopInstall('Veritabanı bağlantısı kurulamadı. Sunucu, port, kullanıcı ve yetkileri kontrol edin.');
}
$values = ['DB_DATABASE' => $database, 'DB_HOST' => $host, 'DB_PORT' => $port, 'DB_USERNAME' => $username, 'DB_PASSWORD' => $password, 'APP_KEY' => 'base64:'.base64_encode(random_bytes(32))];
$content = file_get_contents('.env.example');
foreach ($values as $key => $value) {
    $content = preg_replace_callback('/^'.$key.'=.*$/m', fn () => $key.'="'.addcslashes($value, '\\"$').'"', $content);
}
try {
    $parsed = Dotenv\Dotenv::parse($content);
    foreach ($values as $key => $value) {
        if ($parsed[$key] !== $value) {
            stopInstall('Değer ortam dosyasına güvenle aktarılamadı.');
        }
    }
} catch (Throwable) {
    stopInstall('Ortam dosyası hazırlanamadı.');
}
umask(0077);
if (! touch('.hicret-installing')) {
    stopInstall('Dizin yazılamıyor.');
}
$f = fopen('.env', 'x');
if (! $f || fwrite($f, $content) !== strlen($content)) {
    stopInstall('Ortam dosyası yazılamadı.');
}
fclose($f);

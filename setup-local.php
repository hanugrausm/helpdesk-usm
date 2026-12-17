<?php
// Jalankan lewat PHP CLI pada salinan lokal untuk praktikum.
if (PHP_SAPI !== 'cli') {
    exit;
}
chdir(__DIR__);
function stopSetup($text) {
    fwrite(STDERR, $text.PHP_EOL);
    exit(1);
}

if (PHP_VERSION_ID < 80401) {
    stopSetup('PHP CLI yang dipakai '.PHP_VERSION.'. Dependensi memerlukan PHP 8.4.1 atau lebih baru. Cek php -v dan where php.');
}
$required = ['pdo_sqlite','mbstring','openssl','tokenizer','fileinfo','ctype','dom','xml','xmlwriter','filter','session','iconv'];
$missing = array_filter($required, fn ($name) => !extension_loaded($name));
if ($missing) {
    stopSetup('Aktifkan ekstensi di php.ini untuk CLI lalu jalankan ulang: '.implode(', ', $missing).'. Cek lokasi dengan php --ini.');
}
if (!is_file('vendor/autoload.php')) {
    stopSetup('Dependensi Composer belum tersedia. Jalankan composer install --no-interaction --prefer-dist.');
}
foreach (['bootstrap/cache','storage/framework/cache/data','storage/framework/sessions','storage/framework/views','storage/logs','storage/app/private'] as $dir) {
    if (!is_dir($dir) && !mkdir($dir, 0775, true)) {
        stopSetup("Tidak dapat membuat folder $dir.");
    }
}
if (!is_file('.env') && !copy('.env.example','.env')) {
    stopSetup('Tidak bisa membuat .env. Periksa izin tulis folder.');
}
$env = file_get_contents('.env');
if (!preg_match('/^APP_ENV=local\s*$/m',$env) || !preg_match('/^DB_CONNECTION=sqlite\s*$/m',$env) || preg_match('/^DB_(DATABASE|URL)=.+/m',$env)) {
    stopSetup('Skrip ini khusus konfigurasi SQLite lokal bawaan. Untuk konfigurasi lain, gunakan Artisan secara manual.');
}
function runArtisan($command) {
    passthru(escapeshellarg(PHP_BINARY).' artisan '.$command, $exit);
    if ($exit !== 0) {
        stopSetup("Langkah gagal: php artisan $command. Periksa pesan di atas.");
    }
}
runArtisan('config:clear');
if (preg_match('/^APP_KEY=\s*$/m',$env)) {
    runArtisan('key:generate');
}
$path = 'database/database.sqlite';
if (!file_exists($path) && !touch($path)) {
    stopSetup('Tidak dapat membuat file database.');
}
$connection = new PDO('sqlite:'.$path);
$query = "SELECT COUNT(*) FROM sqlite_master WHERE type='table' AND name='migrations'";
$hasMigrations = $connection->query($query)->fetchColumn();
$needsSeed = !$hasMigrations || !$connection->query("SELECT COUNT(*) FROM migrations WHERE migration='2026_12_17_000001_add_helpdesk_workflow'")->fetchColumn();
$connection = null;
runArtisan('migrate --no-interaction');
if ($needsSeed) {
    runArtisan('db:seed --no-interaction');
}
echo "Persiapan selesai. Akun latihan dan cara menjalankan web ada di MULAI-DI-SINI.txt.".PHP_EOL;

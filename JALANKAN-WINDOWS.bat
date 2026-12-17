@echo off
setlocal
cd /d "%~dp0"
where php >nul 2>nul
if errorlevel 1 (
    echo PHP belum ditemukan. Tambahkan folder PHP 8.4.1 atau lebih baru ke PATH.
    echo Baca MULAI-DI-SINI.txt untuk panduan.
    pause
    exit /b 1
)
if not exist "vendor\autoload.php" (
    where composer >nul 2>nul
    if errorlevel 1 (
        echo Composer 2 belum ditemukan. Pasang Composer dahulu.
        pause
        exit /b 1
    )
    call composer install --no-interaction --prefer-dist
    if errorlevel 1 (
        pause
        exit /b 1
    )
)
php setup-local.php
if errorlevel 1 (
    pause
    exit /b 1
)
echo.
echo Buka alamat yang ditampilkan di bawah ini pada browser.
echo Tekan Ctrl+C untuk menghentikan server lokal.
php artisan serve --no-reload --host=127.0.0.1 --port=8000
pause

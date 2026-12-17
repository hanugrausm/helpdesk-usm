# Helpdesk USM

Web pelaporan gangguan TI dengan Laravel 13.44.1, SQLite, autentikasi sesi, serta antarmuka Blade (MVC), Backbone.js (MVP) dan Vue 3 (MVVM). Contoh penerapan routing dan middleware mengacu pada materi Sub-CPMK0613.

## Memulai

Gunakan PHP CLI 8.4.1 atau lebih baru. Dari direktori yang berisi artisan, jalankan dua perintah berikut.

    php setup-local.php
    php artisan serve --no-reload

Pada Windows tersedia JALANKAN-WINDOWS.bat. Arsip sudah menyertakan vendor dan semua aset antarmuka. Pada salinan Git tanpa vendor, jalankan composer install terlebih dahulu. Lihat [instalasi, akun, dan migrasi](MULAI-DI-SINI.txt) serta [panduan demonstrasi](docs/DEMO-DOSEN.md).

## Alur penanganan

Mahasiswa membuat laporan dan dapat mengubah atau menariknya saat masih menunggu. Admin menugaskan petugas. Petugas yang menerima tugas memulai penanganan dan memberi solusi. Mahasiswa menutup tiket dengan penilaian opsional atau membukanya kembali dengan alasan. Penarikan menggunakan soft delete. Perubahan penugasan memindahkan akses petugas.

Target penanganan contoh untuk prioritas tinggi, sedang dan rendah adalah 8, 24 dan 72 jam kalender. Waktu dihitung sampai solusi diberikan. Pembukaan ulang memulai target baru. Laporan menggunakan waktu pembuatan sebagai filter periode dan solusi terakhir untuk perhitungan ketepatan waktu. Grafik mingguan menghitung peristiwa pemberian solusi, termasuk jika tiket dibuka kembali.

Bukti JPG, PNG atau PDF disimpan di storage/app/private dan diunduh lewat route yang memeriksa policy. Notifikasi tersedia di web dan diperbarui saat halaman dimuat. Administrator dapat mengekspor CSV atau membuka dialog cetak browser untuk menyimpan PDF.

## Verifikasi

    php artisan route:list -v
    php artisan route:list -v --path=admin-panel
    php artisan test

PHPUnit memakai SQLite di memori sesuai phpunit.xml. Jalankan pengujian tanpa variabel eksternal DB_DATABASE atau cache konfigurasi produksi. Skenario baru memeriksa pemisahan akses, validasi, transisi, lampiran, notifikasi, laporan, dan pencarian lintas halaman.

## Batas penggunaan

Paket ditujukan untuk praktikum lokal. Target waktu, nama petugas dan data simulasi dapat disesuaikan. Belum ada integrasi SSO kampus, pengiriman email atau pemindaian antivirus lampiran. Hindari menggunakan data pribadi untuk demonstrasi. Lisensi font Plus Jakarta Sans dan ikon Lucide tersedia di public/fonts.

## Deploy Railway Free

Ikuti [PANDUAN-DEPLOY-RAILWAY.txt](PANDUAN-DEPLOY-RAILWAY.txt). Dockerfile menggunakan PHP 8.4 dan Apache dengan document root public/. Volume /data diperlukan untuk SQLite, sesi, cache database, dan lampiran privat. Jangan commit output generator konfigurasi.

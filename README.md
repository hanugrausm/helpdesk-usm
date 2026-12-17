# Helpdesk USM

Web pelaporan gangguan TI dengan Laravel 13.44.1, SQLite, autentikasi sesi, serta antarmuka Blade (MVC), Backbone.js (MVP) dan Vue 3 (MVVM). Contoh penerapan routing dan middleware mengacu pada materi Sub-CPMK0613 dan Modul Praktikum Pemrograman Framework USM (29 Oktober 2026).

Versi aset lokal: Backbone.js 1.6.0, Underscore 1.13.7, jQuery 3.7.1, dan Vue 3.5.13. Composer 2 menggunakan composer.lock. Node.js 18+ diperlukan hanya untuk fake-view test MVP (tidak wajib untuk menjalankan website dan tidak perlu npm install untuk test tersebut).

## Memulai

Gunakan PHP CLI 8.4.1 atau lebih baru. Dari direktori yang berisi artisan, jalankan perintah berikut. Paket pengumpulan tidak menyertakan vendor Composer sesuai checklist modul; dependensi dipasang dari composer.lock.

    composer install --no-interaction --prefer-dist
    php setup-local.php
    php artisan serve --no-reload

Pada Windows tersedia JALANKAN-WINDOWS.bat yang memasang dependensi bila belum ada (Composer 2 harus tersedia). Buka http://127.0.0.1:8000. Aset Backbone, jQuery, Underscore dan Vue tersedia secara lokal di public/vendor; tidak perlu npm install untuk menjalankan web. Lihat [instalasi, akun, dan migrasi](MULAI-DI-SINI.txt) serta [panduan demonstrasi](docs/DEMO-DOSEN.md).

## Alur penanganan

Mahasiswa membuat laporan dan dapat mengubah atau menariknya saat masih menunggu. Admin menugaskan petugas. Petugas yang menerima tugas memulai penanganan dan memberi solusi. Mahasiswa menutup tiket dengan penilaian opsional atau membukanya kembali dengan alasan. Penarikan menggunakan soft delete. Perubahan penugasan memindahkan akses petugas.

Target penanganan contoh untuk prioritas tinggi, sedang dan rendah adalah 8, 24 dan 72 jam kalender. Waktu dihitung sampai solusi diberikan. Pembukaan ulang memulai target baru. Laporan menggunakan waktu pembuatan sebagai filter periode dan solusi terakhir untuk perhitungan ketepatan waktu. Grafik mingguan menghitung peristiwa pemberian solusi, termasuk jika tiket dibuka kembali.

Bukti JPG, PNG atau PDF disimpan di storage/app/private dan diunduh lewat route yang memeriksa policy. Notifikasi tersedia di web dan diperbarui saat halaman dimuat. Administrator dapat mengekspor CSV atau membuka dialog cetak browser untuk menyimpan PDF.

## Verifikasi

    php artisan route:list -v
    php artisan route:list -v --path=admin-panel
    php artisan test
    npm run test:mvp

PHPUnit memakai SQLite di memori sesuai phpunit.xml. Jalankan pengujian tanpa variabel eksternal DB_DATABASE atau cache konfigurasi produksi. Skenario baru memeriksa pemisahan akses, validasi, transisi, lampiran, notifikasi, laporan, dan pencarian lintas halaman.

## Dokumentasi akademik

- [Arsitektur MVC/MVP/MVVM, ERD dan workflow](docs/ARSITEKTUR.md).
- [Kontrak tiga endpoint JSON](docs/API.md).
- [Matriks 16 skenario uji akhir dan hasil verifikasi](docs/PENGUJIAN-AKHIR.md).
- [Checklist UAS, rancangan demo dan panduan refleksi](docs/PERSIAPAN-UAS.md).
- [Panduan demonstrasi routing dan middleware](docs/DEMO-DOSEN.md).

## Batas penggunaan

Paket ditujukan untuk praktikum lokal. Target waktu, nama petugas dan data simulasi dapat disesuaikan. Belum ada integrasi SSO kampus, pengiriman email atau pemindaian antivirus lampiran. Hindari menggunakan data pribadi untuk demonstrasi. Lisensi font Plus Jakarta Sans dan ikon Lucide tersedia di public/fonts.

## Deploy Railway Free

Ikuti [PANDUAN-DEPLOY-RAILWAY.txt](PANDUAN-DEPLOY-RAILWAY.txt). Dockerfile menggunakan PHP 8.4 dan Apache dengan document root public/. Volume /data diperlukan untuk SQLite, sesi, cache database, dan lampiran privat. Jangan commit output generator konfigurasi.

## Pengaturan sistem dan backup

Owner dapat membuka **Pengaturan sistem** untuk mengubah nama website, pengumuman, durasi sesi, opsi cookie sesi setelah browser ditutup, dan SLA. Nilai session dari environment dipakai sebelum konfigurasi pertama disimpan; sesudahnya nilai database mempunyai prioritas. Sesi browser dapat dipertahankan oleh fitur pemulihan sesi browser. SLA baru berlaku untuk tiket baru, perubahan prioritas atau tiket yang dibuka kembali, bukan perubahan massal atas tenggat yang sudah tersimpan.

Backup .hdb merupakan paket data aplikasi SQLite, bukan dump SQL mentah. Paket memuat akun (termasuk hash kata sandi dan arsip), kategori, tiket, peristiwa tiket, notifikasi, log akses, pengaturan dan lampiran privat yang direferensikan tiket. Sesi, token, antrean, cache, file .env, dan APP_KEY tidak dicadangkan. File dienkripsi dengan passphrase cadangan yang berbeda dari password Owner, melalui AES-256-GCM dan derivasi PBKDF2. Simpan file serta passphrase secara terpisah; tidak ada pemulihan passphrase.

Batas paket 12 MiB dan 20.000 baris, tanpa pemotongan data, untuk menghindari penggunaan memori berlebih. Backup gagal jika lampiran yang direferensikan hilang. Restore memerlukan password akun Owner, passphrase file, versi skema yang sama, dan konfirmasi eksplisit. Unduh backup terkini dahulu: restore mengganti data aplikasi saat ini dengan data dari file, mengakhiri seluruh sesi dan menggunakan kredensial akun dari backup. Lampiran dipersiapkan pada jalur baru sebelum transaksi database; relasi yang tidak valid membatalkan transaksi dan mempertahankan lampiran lama. Mekanisme penguncian file ditujukan bagi satu service SQLite dengan volume yang sama, seperti deployment Railway saat ini. Jangan menjalankan migrasi/skrip CLI bersamaan dengan backup atau restore. Untuk paket besar atau pemulihan infrastruktur gunakan cadangan volume di luar aplikasi.

## Akses Owner dan Dosen

Migrasi mempromosikan akun Admin aktif dengan username hans menjadi Owner, tanpa mengganti kredensial. Jika ada data tetapi akun tersebut tidak ditemukan, migrasi berhenti agar akun lain tidak dipromosikan tanpa izin. Instalasi baru memiliki Owner demo dari seeder. Akun Dosen Krida Pandu Gunata, S.Pd., M.Kom. dibuat nonaktif dengan sandi acak. Owner membuka Pengguna, memilih akun Dosen, mengatur sandi dan status Aktif. Username awal dosen (dosen-2 bila sudah dipakai). Portal /akademik berisi dokumen, hasil uji dan latihan MVC/MVP/MVVM terpisah dari tiket asli. Backup generasi lama tanpa Owner tidak dapat dipulihkan langsung setelah perubahan role; buat backup baru setelah upgrade.

## Finalisasi sistem

- Portal Dosen: Interactive Testing Lab dan API Playground memakai SQLite in-memory, Eloquent Ticket dan TicketPolicy asli, snapshot sesi (maksimum 30 tiket). Workflow contoh terpisah dari notifikasi dan lampiran operasional. Rubrik interaktif tidak menyimpan nilai resmi.
- Owner: Audit trail menyimpan maksimal 5.000 peristiwa terbaru dan hanya metadata perubahan; System Health menunjukkan status dan ruang bebas filesystem volume yang digunakan lampiran, bukan kuota Railway. Panel tidak menggantikan monitoring eksternal ketika aplikasi tidak dapat diakses.
- 2FA Owner opsional (TOTP 6 digit/30 detik, dengan setup manual). Simpan delapan recovery code sekali pakai offline. Kode yang dipakai tidak bisa digunakan lagi. Backup/restore memerlukan 2FA jika aktif. Secret dienkripsi dengan APP_KEY; jangan ubah APP_KEY sembarangan. Jika HP dan semua kode hilang, operator server yang sah dapat menjalankan `php artisan helpdesk:reset-owner-2fa hans` secara interaktif. Tidak ada endpoint bypass web.
- Audit trail tidak masuk backup, tetap tersimpan pada volume selama restore di instalasi yang sama. Registrasi 2FA juga tidak tercadangkan dan direset saat restore; aktifkan ulang setelahnya.
- Workflow GitHub Actions menjalankan instalasi baru, PHPUnit, dan fake-view test pada push/pull request. Tidak membutuhkan secret tambahan. Hasil CI baru tersedia setelah workflow berjalan di repository; kuota/actions mengikuti pengaturan GitHub, jangan aktifkan pembayaran otomatis bila ingin gratis.

Changelog: [docs/CHANGELOG.md](docs/CHANGELOG.md).

## Identitas visual

Logo Helpdesk USM dibuat khusus untuk project ini. Favicon ICO dan PNG, apple-touch-icon, logo antarmuka serta ikon manifest 192/512 px tersedia secara lokal. Manifest menyediakan metadata ikon shortcut web pada browser yang mendukungnya; tidak ada service worker atau mode offline. Logo bukan lambang resmi universitas.

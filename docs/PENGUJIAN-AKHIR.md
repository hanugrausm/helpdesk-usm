# Matriks pengujian akhir (modul halaman 36)

**Tanggal uji:** 17 Desember 2026 (WIB).  
**Lingkungan:** PHP 8.4 CLI, Laravel 13.44.1, SQLite lokal terpisah, Chromium melalui Playwright, data seeder fiktif. Server menggunakan port 8394 dan tidak terhubung ke deployment Railway. Pengujian ini mengotomasi langkah browser dan HTTP yang dapat diulang secara manual; bukan klaim bahwa mahasiswa sendiri telah menjalankan semua skenario secara manual atau bahwa server produksi telah diuji.

| ID | Skenario | Langkah / ekspektasi | Aktual / bukti | Hasil |
|---|---|---|---|---|
| M01 | Tamu membuka /tickets | Buka /tickets tanpa sesi; harus ke login. | GET /tickets sebagai tamu diarahkan ke /login. | LULUS |
| M02 | Login password salah | Isi akun fiktif dengan password salah; pesan generik dan tetap tamu. | Password salah: pesan generik, tetap di halaman masuk. | LULUS |
| M03 | Login dan logout | Login dengan kredensial lokal, logout, coba GET API lagi; 401. | Login berhasil, logout HTTP 302, API setelah logout HTTP 401. | LULUS |
| M04 | Create valid | Masukkan form lengkap; cek satu record dan owner dari sesi. | POST web 302; satu record dibuat dan owner berasal dari sesi, bukan user_id kiriman. | LULUS |
| M05 | Judul terlalu pendek | Kirim title abc melalui request dengan token valid; tidak membuat record. | Judul pendek HTTP 422; jumlah record tidak berubah. | LULUS |
| M06 | Kategori tidak ada | Kirim category_id=999999; harus ditolak. | Kategori tidak ada HTTP 422; tidak ada insert. | LULUS |
| M07 | Update data dan status | Edit tiket open, Admin tugaskan, Petugas mulai dan beri solusi, Mahasiswa tutup. | Edit berhasil; ID sama melewati assigned, in_progress, resolved, closed melalui role yang sah. | LULUS |
| M08 | Delete tiket milik sendiri | Tarik tiket open; daftar/detail tidak lagi memuat tiket (soft delete). | DELETE 302; soft delete tercatat dan detail tidak tersedia (404). | LULUS |
| M09 | Akses lintas pemilik | Akun Bima membuka/mengubah/menghapus tiket Alya; harus 403. | Akun lain: detail/edit/update/delete serta API detail ditolak HTTP 403. | LULUS |
| M10 | API tanpa login | GET /api/tickets dengan Accept JSON; 401. | GET /api/tickets tanpa sesi menghasilkan HTTP 401 JSON. | LULUS |
| M11 | API filter dan isolasi | Login Alya, GET status=open&priority=high; semua hasil milik Alya. | API filter status + prioritas HTTP 200, setiap hasil hanya milik sesi. | LULUS |
| M12 | POST API invalid | Kirim priority=urgent; 422 + errors. | API input prioritas invalid HTTP 422 beserta errors.priority, data tidak berubah. | LULUS |
| M13 | MVP filter dan jaringan gagal | Gabungkan status/priority/q, cari nol hasil, blokir request API, ulangi setelah pulih. | MVP filter AND tepat, nol hasil, request jaringan gagal terlihat, muat ulang pulih. | LULUS |
| M14 | Vue create dan computed | Isi form Vue, lihat counter, kirim sekali; cek reset dan jumlah high. | Vue create sukses satu record, form reset, counter judul dan computed high cocok dengan daftar. | LULUS |
| M15 | Escaping tag/script | Buat judul bertag script fiktif; cek Blade, MVP, Vue menampilkan teks tanpa eksekusi. | Judul bertag tampil literal di Blade, Backbone, Vue; script tidak dieksekusi. | LULUS |
| M16 | Proteksi mutasi request | Kirim POST menggunakan sesi browser tanpa token yang sah; data tidak berubah. | Mutasi browser context tanpa token yang sah ditolak HTTP 419; tidak ada insert. | LULUS |

## Ringkasan pengujian otomatis

| Suite | Perintah | Hasil terverifikasi |
|---|---|---|
| PHPUnit | php artisan test | 40 passed, 421 assertions |
| Presenter tanpa DOM | npm run test:mvp | 5 passed, 0 failed |
| Skenario modul M01–M16 | Playwright + request HTTP melalui browser context | 16/16 lulus |

M07 dan M08 sengaja mengikuti pengembangan aturan bisnis: status tidak bebas diubah oleh pelapor dan penghapusan berupa soft delete. Detail lintas akun diverifikasi untuk web dan API. M16 menggunakan request HTTP dari browser context dengan sesi tetapi tanpa token; tidak menganggap PHPUnit otomatis membuktikan CSRF browser. Pengujian bukan jaminan bebas bug.

## Cara mereproduksi

1. Gunakan database SQLite demonstrasi terpisah; jangan pengujian mutasi terhadap data Railway.
2. Jalankan migration dan seeder di database baru menggunakan instruksi README. Siapkan akun fiktif Alya, Bima, Admin, dan Petugas.
3. Jalankan `php artisan test` dan `npm run test:mvp`.
4. Ikuti langkah setiap baris tabel. Untuk status HTTP buka DevTools Network atau gunakan console sesuai docs/API.md. Pada pengujian M13 blokir endpoint API melalui DevTools / Offline setelah halaman MVP sudah dimuat (jangan sampai stylesheet atau JS awal gagal dimuat).
5. Saat demonstrasi, tunjukkan dua akun berbeda, alur status, panel MVP dan panel MVVM; simpan bukti hasil aktual sendiri, bukan mengganti hasil yang berbeda.

Bukti mesin: `docs/bukti-pengujian-akhir.json` menyimpan hasil skenario yang benar-benar dijalankan. Pemeriksaan pada deployment Railway dan clone GitHub yang sebenarnya masih perlu dilakukan oleh pemilik repository.

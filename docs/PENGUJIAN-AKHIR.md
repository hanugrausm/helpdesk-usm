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
| PHPUnit | php artisan test | 45 passed, 511 assertions |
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

## Pengujian role dan portal akademik

Lima pengujian fitur tambahan lulus: migrasi Hans tanpa perubahan password, migrasi menolak promosi Admin yang salah, Admin tidak dapat melakukan eskalasi role atau operasi sistem, login Dosen dan pemisahan sesi demo, serta penolakan akses portal dari Mahasiswa dan Petugas. 16 skenario browser sebelumnya adalah hasil versi sebelum pembagian role; PHPUnit terbaru menguji regresi fitur dan role baru. Portal menyediakan uji langsung yang terbatas pada API latihan dan akses yang aman, tanpa menjalankan PHPUnit atau mengubah database produksi.

## Rincian 45 PHPUnit test (hasil versi Owner/Dosen)

| No | Suite | Test | Assertions | Hasil |
|---|---|---|---:|---|
| 1 | ExampleTest | that true is true | 1 | LULUS |
| 2 | AcademicRolesTest | existing hans is promoted without changing credentials and lecturer is provisioned once | 5 | LULUS |
| 3 | AcademicRolesTest | migration does not promote unrelated admin when hans is missing | 3 | LULUS |
| 4 | AcademicRolesTest | admin cannot open system or escalate privileges | 42 | LULUS |
| 5 | AcademicRolesTest | lecturer login and online documents and session demo are isolated | 35 | LULUS |
| 6 | AcademicRolesTest | student and agent are denied academic portal | 4 | LULUS |
| 7 | BackupRestoreTest | encrypted backup roundtrip with attachments and archived accounts | 30 | LULUS |
| 8 | BackupRestoreTest | backup restore are admin only and require reauthentication | 7 | LULUS |
| 9 | BackupRestoreTest | tampering is rejected and missing attachment fails closed | 6 | LULUS |
| 10 | BackupRestoreTest | invalid relations roll back database and keep existing attachment | 9 | LULUS |
| 11 | DeleteUserTest | archive releases credentials and new account cannot inherit data | 26 | LULUS |
| 12 | DeleteUserTest | only admin can archive and cannot archive self | 6 | LULUS |
| 13 | DeleteUserTest | archived staff assignment released and admin can confirm for archived reporter | 12 | LULUS |
| 14 | ExampleTest | the application redirects root to tickets | 2 | LULUS |
| 15 | HelpdeskTest | slide 11 guest student staff and admin | 20 | LULUS |
| 16 | HelpdeskTest | staff can only see assigned tickets and cannot submit | 13 | LULUS |
| 17 | HelpdeskTest | end to end resolution reopening and rating | 54 | LULUS |
| 18 | HelpdeskTest | private evidence and type validation | 9 | LULUS |
| 19 | HelpdeskTest | search includes the second page but only in scope | 9 | LULUS |
| 20 | HelpdeskTest | account controls and category in use | 12 | LULUS |
| 21 | HelpdeskTest | login and logout | 8 | LULUS |
| 22 | HelpdeskTest | admin report export respects period | 6 | LULUS |
| 23 | HelpdeskTest | demo views and seed are repeatable | 18 | LULUS |
| 24 | RestoreUserTest | admin can restore original account and login with new password | 25 | LULUS |
| 25 | RestoreUserTest | restore cannot take over reused email or username | 11 | LULUS |
| 26 | RestoreUserTest | restore only for admin and archived user | 5 | LULUS |
| 27 | RestoreUserTest | all roles can login using username or email | 30 | LULUS |
| 28 | SystemSettingsTest | only admin can read or change settings | 7 | LULUS |
| 29 | SystemSettingsTest | settings apply to ui session and new ticket deadlines | 17 | LULUS |
| 30 | SystemSettingsTest | invalid settings are not saved | 4 | LULUS |
| 31 | TicketFeatureTest | guest is redirected from web list | 2 | LULUS |
| 32 | TicketFeatureTest | guest api gets unauthorized json | 1 | LULUS |
| 33 | TicketFeatureTest | owner is set by server even if input is forged | 3 | LULUS |
| 34 | TicketFeatureTest | short title is rejected without insert | 3 | LULUS |
| 35 | TicketFeatureTest | non owner cannot read update or delete | 4 | LULUS |
| 36 | TicketFeatureTest | api list does not leak other users ticket | 4 | LULUS |
| 37 | TicketFeatureTest | api create and invalid input | 6 | LULUS |
| 38 | TicketFeatureTest | owner can edit open ticket and withdraw but cannot resolve | 10 | LULUS |
| 39 | TicketFeatureTest | non existent category is rejected | 3 | LULUS |
| 40 | TicketFeatureTest | non owner cannot view other users ticket via api | 1 | LULUS |
| 41 | TicketFeatureTest | api search with no matching results returns empty data | 3 | LULUS |
| 42 | UsernameTest | username from first name is unique and login accepts both identifiers | 14 | LULUS |
| 43 | UsernameTest | admin and user can manage username with duplicate protection | 13 | LULUS |
| 44 | UsernameTest | inactive user cannot log in with username | 3 | LULUS |
| 45 | UsernameTest | admin creation generates from first name when username is blank | 5 | LULUS |

## Rincian fake-view test MVP

- filter status AND prioritas: tepat satu hasil dan query dikirim ke API: **LULUS**
- kombinasi filter tidak cocok: hasil kosong: **LULUS**
- kegagalan repository membersihkan data lama dan memberikan pesan error: **LULUS**
- pagination mempertahankan filter dan menampilkan metadata server: **LULUS**
- respons lama yang terlambat tidak menimpa hasil request terbaru: **LULUS**

## Verifikasi browser portal Dosen

Chromium lokal: login Dosen diarahkan ke portal; lima pemeriksaan HTTP langsung lulus; tabel hasil terlihat; filter MVP menghasilkan satu tiket open/high; form MVVM menambah satu tiket latihan; MVC menampilkan tiket yang sama; jumlah tiket dalam database layanan tidak berubah. Layout diperiksa pada desktop dan viewport 390 px.

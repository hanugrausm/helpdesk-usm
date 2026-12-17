# Persiapan pengumpulan tugas akhir Pemrograman Framework

## Checklist pengumpulan (modul halaman 34–36)

- [ ] Repository atau ZIP bersih (tanpa .env asli, database berisi informasi nyata, secret Railway atau vendor Composer).
- [ ] README, dokumentasi API, diagram arsitektur, ERD.
- [ ] Jalankan `php artisan test` sendiri dan rekam hasil test (baseline + tambahan).
- [ ] Jalankan `npm run test:mvp` sendiri dan rekam hasil fake-view test.
- [ ] Ikuti matriks uji manual `docs/PENGUJIAN-AKHIR.md`; simpan bukti aktual dan catat bila terjadi kegagalan.
- [ ] Video 3–5 menit atau demonstrasi langsung sesuai instruksi dosen.
- [ ] Refleksi pribadi 200–300 kata (MVC/MVP/MVVM, keputusan pengembangan, setidaknya satu keterbatasan keamanan).
- [ ] Siapkan catatan pemakaian AI dan verifikasi bahwa kamu dapat menjelaskan fungsi yang dipilih dosen serta memodifikasi kode secara langsung.

## Rancangan demonstrasi 3–5 menit

1. Pembukaan (20 detik): masalah pelaporan gangguan TI kampus dan tujuan Helpdesk USM.
2. MVC dan routing (40 detik): tampilkan struktur folder, route list, controller, Eloquent dan Blade.
3. Alur tiket (60–80 detik): Mahasiswa membuat tiket, Admin menugaskan, Petugas memproses; konfirmasi pelapor. Tunjukkan tiket milik orang lain ditolak menggunakan akun berbeda.
4. MVP (40 detik): tunjukkan filter, `TicketPresenter` yang independen dan hasil `npm run test:mvp`.
5. MVVM (40 detik): v-model, counter judul, computed high, filter dan create via API.
6. Penutup (40 detik): pengujian Laravel, pengayaan RBAC, arsip, SLA, backup, dan deployment. Jangan tampilkan password atau isi file .env.

## Bahan refleksi (draft; wajib disesuaikan dengan pemahaman dan pengalaman sendiri)

Pengembangan Helpdesk USM berangkat dari modul praktikum yang menggunakan satu proyek untuk mempelajari tiga pola arsitektur. Laravel MVC dipertahankan sebagai fondasi karena routing, controller, model Eloquent dan Blade menyediakan alur request yang dapat ditelusuri. Validasi tidak hanya dilakukan pada tampilan, tetapi juga melalui Form Request. Policy dan query scope menjaga pemisahan data berdasarkan kepemilikan, peran, dan penugasan.

Panel Backbone menggunakan pendekatan MVP dengan Presenter eksplisit. View menangani event serta menampilkan hasil, sedangkan Presenter mengatur filter dan pagination melalui repository. Pengujian menggunakan fake model, view, dan repository menunjukkan bahwa logika Presenter dapat diperiksa tanpa bergantung pada DOM. Panel Vue menggunakan pendekatan MVVM melalui reactive state, v-model, computed serta watch. Counter karakter, jumlah tiket prioritas tinggi pada halaman aktif, dan validasi antarmuka menunjukkan bagaimana perubahan state dapat langsung memengaruhi tampilan. Ketiga pola tetap memanfaatkan API serta database yang sama.

Pengayaan proyek mengubah portal mandiri menjadi layanan dengan pelapor, admin dan petugas. Status tiket mengikuti aturan yang lebih ketat dibandingkan contoh awal; pengguna tidak dapat langsung menyatakan tiket selesai tanpa proses penanganan. Fitur arsip pengguna menjaga keterkaitan riwayat, sedangkan pengaturan sistem dan cadangan data meningkatkan pengelolaan aplikasi. Pengujian otomatis membantu membuktikan operasi normal, validasi negatif dan penolakan akses lintas akun. Walaupun demikian, sistem belum siap untuk penggunaan produksi kampus tanpa evaluasi keamanan tambahan, misalnya pemindaian lampiran, audit konfigurasi deployment, dan prosedur pemulihan yang diuji berkala. Keberhasilan test tidak berarti seluruh risiko telah dihilangkan.

**Catatan integritas:** draft ini disusun dengan bantuan AI. Ubah bagian refleksi menjadi penjelasan sendiri tentang hal yang benar-benar kamu pahami dan lakukan. Catat bantuan AI secara jujur, termasuk bantuan pengembangan, review, debugging, pengujian dan dokumentasi, serta ikuti kebijakan dosen. Jangan menampilkan data pribadi atau kredensial operasional ketika demo.

## Pertanyaan latihan dosen

- Apa perbedaan middleware role dan TicketPolicy?
- Mengapa route API berada pada grup web Laravel?
- Apa yang terjadi saat pengguna mencoba mengubah user_id dari browser?
- Mengapa Presenter tidak mengakses DOM langsung?
- Bagaimana computed highPriorityCount dihitung, dan mengapa hanya menghitung satu halaman?
- Mengapa pengaturan SLA baru tidak menghitung ulang seluruh tiket lama?
- Mengapa akun diarsipkan, bukan dihapus?
- Apa konsekuensi restore backup dan alasan sesi login tidak dicadangkan?

# Panduan evaluasi Helpdesk USM

## Coba langsung di portal

1. Buka **Hasil pengujian** untuk melihat 16 skenario sesuai modul, hasil PHPUnit, fake-view test MVP, dan lingkungan pengujian.
2. Di portal, klik **Jalankan uji**. Pemeriksaan HTTP akan memeriksa API demo, filter, validasi 422, dan untuk Dosen, penolakan akses 403 pada dua endpoint operasional.
3. Buka **Demo MVC**. Buat tiket latihan menggunakan form, lalu lihat hasilnya pada daftar. Controller Laravel memproses data dan Blade menampilkannya.
4. Pada **Demo MVP**, pilih status Open dan prioritas High. View Backbone menerima input, Presenter mengatur permintaan dan memfilter hasil yang ditampilkan.
5. Pada **Demo MVVM**, perhatikan computed jumlah tiket prioritas tinggi dan counter karakter. Buat tiket melalui form Vue dan lihat data baru tanpa refresh halaman.
6. Kembali ke MVC untuk mengecek tiket yang sama. Reset demo jika ingin kembali ke kondisi awal.

## Pemisahan demo dan layanan asli

Data demo bersifat fiktif dan berada pada sesi login. Komponen frontend Backbone dan Vue menggunakan kode panel operasional dengan endpoint demonstrasi yang terpisah. Demonstrasi MVC memakai controller dan Blade dengan penyimpanan sesi; aplikasi operasional memakai Eloquent dan database sebagaimana dijelaskan dalam diagram arsitektur.

Akun Dosen tidak dapat mengakses data pengguna dan tiket asli maupun pengaturan sistem. Pengujian mutasi, interaksi berbagai role, CSRF, dan backup/restore dilakukan di lingkungan pengujian lokal terisolasi; hasilnya tersedia di portal, bukan dijalankan pada database produksi.

## Fokus evaluasi

- Pemisahan tanggung jawab pada MVC, MVP dan MVVM.
- Routing, middleware, autentikasi, validasi request dan policy.
- Kontrak API JSON, pagination, filtering dan error handling.
- Integritas alur penanganan, kepemilikan tiket dan penugasan.
- Batas keamanan sistem dan perbedaan uji langsung dengan bukti pengujian lokal.

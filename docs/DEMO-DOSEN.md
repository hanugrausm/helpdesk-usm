# Demonstrasi routing dan middleware di Helpdesk USM

Materi Sub-CPMK0613 membahas cara Laravel memilih tujuan permintaan dan memeriksa akses. Contoh admin dan mahasiswa pada slide 11 dipakai langsung. Peran Petugas TI merupakan tambahan untuk menangani gangguan.

## 1. Tunjukkan alur request

Buka routes/web.php. Cari baris berikut di dalam grup auth, log.akses, dan aktif.

    Route::get('/admin-panel', [DashboardController::class, 'index'])
        ->middleware('cek.role:admin')->name('admin.panel');

GET adalah metode HTTP. /admin-panel adalah alamat. DashboardController@index memasok data dasbor. Middleware auth memeriksa sesi, aktif memeriksa kondisi akun, dan cek.role menerima parameter admin.

Jalankan perintah berikut untuk memperlihatkan daftar middleware pada route tersebut.

    php artisan route:list -v --path=admin-panel

Di bootstrap/app.php, alias cek.role terhubung ke app/Http/Middleware/CekRole.php. Jika syarat terpenuhi, middleware meneruskan permintaan melalui $next($request). Jika peran tidak sesuai, permintaan GET halaman biasa diarahkan ke beranda dengan pesan. Permintaan JSON atau perubahan data yang tidak berizin mendapat HTTP 403. LogAccess menyimpan nama rute, pelaku, metode, objek, waktu, dan status respons untuk permintaan yang melaluinya.

## 2. Coba URL yang sama dengan tiga kondisi

| Kondisi | Buka /admin-panel | Bukti |
| --- | --- | --- |
| Belum masuk | Dialihkan ke /login | Halaman masuk |
| Masuk sebagai Alya | Dialihkan ke /dashboard | Peringatan akses dan dasbor mahasiswa |
| Masuk sebagai administrator | Diteruskan ke controller | Ringkasan layanan dan menu administrasi |

Ketik alamat langsung di bilah alamat agar pemeriksaan oleh server terlihat. Di Log akses, perhatikan respons 302 pada pengalihan dan 200 pada akses admin. Browser mengikuti pengalihan secara otomatis. Untuk API tanpa sesi, permintaan ke /api/tickets dengan header Accept application/json mendapat 401.

## 3. Peragakan satu tiket sampai selesai

1. Masuk sebagai Alya. Buat tiket gangguan Wi-Fi. Catat nomor lalu keluar.
2. Masuk sebagai administrator. Buka Perlu penugasan, pilih tiket tadi, lalu tugaskan kepada Dimas Putra.
3. Gunakan akun Sari untuk menunjukkan bahwa tiket Dimas tidak muncul di antreannya. URL detail tiket itu juga dilindungi oleh TicketPolicy.
4. Masuk sebagai Dimas. Buka Tugas saya, pilih Mulai penanganan, beri komentar dan kirim solusi yang berisi sedikitnya 10 karakter.
5. Masuk lagi sebagai Alya. Pilih Tinjau solusi lalu beri penilaian dan tutup tiket. Untuk demonstrasi lanjutan, pilih Masih bermasalah sebelum penutupan dan tuliskan alasannya.
6. Periksa riwayat, notifikasi, dan laporan admin. Akses lewat menu Profil dengan mengeklik nama atau avatar kanan atas.

## 4. Hubungkan ke materi praktikum sebelumnya

| Bagian | Lokasi implementasi |
| --- | --- |
| MVC | TicketController, model Ticket dan resources/views/tickets |
| MVP | public/js/mvp.js memisahkan Collection, View dan repository; public/js/ticket-presenter.js memuat Presenter independen |
| MVVM | public/js/mvvm.js memakai data reaktif, computed, watch dan v-model |
| API sesi | TicketApiController dan prefix api pada routes/web.php |
| Hak akses objek | app/Policies/TicketPolicy.php dan Ticket::visibleTo |
| Validasi | app/Http/Requests/TicketRequest.php dan TicketFilter.php |
| Aktivitas | WorkflowController, TicketService dan tabel ticket_events |
| Pengujian | tests/Feature/HelpdeskTest.php dan TicketFeatureTest.php |

Middleware memeriksa akses ke jenis halaman. Policy memeriksa kepemilikan atau penugasan untuk satu tiket. Query visibleTo membatasi isi daftar dan grafik. Hal ini mencegah petugas melihat tugas milik petugas lain walaupun keduanya dapat membuka halaman petugas.

Proteksi formulir berasal dari grup web Laravel. Form Blade memakai @csrf dan formulir Vue mengirim X-CSRF-TOKEN. Pengujian HTTP Laravel lazimnya melewati pemeriksaan CSRF saat pengujian otomatis. Untuk memperlihatkan alur formulir sesungguhnya, peragakan pengiriman melalui browser.

## 5. Penutup singkat

“Pada web Helpdesk USM, routing menentukan controller yang menangani permintaan. Middleware memeriksa sesi dan peran sebelum controller dijalankan. Saat saya membuka alamat admin dengan akun mahasiswa, sistem mengarahkan saya kembali ke beranda. Untuk tiket tertentu, policy juga memastikan bahwa hanya pihak yang berwenang dapat membuka atau mengubahnya.”

**Versi Owner/Dosen:** akun Dosen diarahkan ke /akademik untuk dokumentasi, hasil pengujian dan demo dengan data sesi fiktif. Hak administrator pada bagian pengaturan sistem dan log dialihkan ke Owner; Admin tetap menangani tiket, kategori, pengguna mahasiswa/petugas dan laporan operasional.

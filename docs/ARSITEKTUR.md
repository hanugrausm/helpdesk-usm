# Arsitektur Helpdesk USM

Berdasarkan Modul Praktikum Pemrograman Framework (29 Oktober 2026), bagian B, pertemuan 8–9 dan pengayaan F.2. Implementasi ini menggunakan satu backend Laravel, tiga cara penyajian antarmuka, serta satu database SQLite. MVC bukan hanya frontend Blade: MVC adalah pembagian tanggung jawab server, termasuk route, controller dan model.

## 1. Laravel MVC dan alur layanan

```mermaid
flowchart LR
    Browser["Browser pengguna"] --> Route["routes/web.php"]
    Route --> MW["Middleware: auth, aktif, cek.role, log.akses"]
    MW --> C["Controller"]
    C --> VLD["Form Request / TicketPolicy"]
    C --> S["TicketService / WorkflowController"]
    S --> M["Model Eloquent"]
    M <--> DB[("SQLite")]
    C --> V["Blade View / JSON API"]
    V --> Browser
```

- Model: `app/Models/User.php`, `Ticket.php`, `Category.php` dan model riwayat/notifikasi.
- Controller: `TicketController` untuk CRUD, `TicketApiController` untuk API, `WorkflowController` untuk transisi, `AdminController` dan `SystemController` untuk administrasi.
- View: `resources/views/tickets/`, layout dan halaman admin.
- Middleware memeriksa sesi, status akun dan role; Policy memastikan pengguna hanya dapat mengakses objek yang diizinkan. Query `Ticket::visibleTo()` mengisolasi daftar sebelum pagination.
- Form Request memvalidasi data server; layanan memakai transaksi untuk penulisan tiket dan peristiwa.
- JSON API berada di grup web yang memakai autentikasi sesi, bukan token API publik.

## 2. Backbone + MVP eksplisit

```mermaid
flowchart LR
    User["Pengguna"] --> View["TicketView: event & render pasif"]
    View -->|filter / page| P["TicketPresenter"]
    P -->|list params| Repo["Repository HTTP"]
    Repo <--> API["Laravel /api/tickets"]
    P -->|reset| Model["Backbone TicketCollection"]
    Model -->|toJSON| P
    P -->|renderItems / state| View
```

`public/js/mvp.js` mengikat Backbone Model, Collection, passive View dan repository; `public/js/ticket-presenter.js` memuat Presenter independen dari DOM. Presenter menyimpan filter, menggabungkan status AND prioritas, mengatur halaman, memanggil repository, memperbarui koleksi, serta mengabaikan respons lama melalui sequence. API juga memfilter di server supaya pagination lintas halaman konsisten. Filter client bukan proteksi keamanan.

`tests/JavaScript/ticket-presenter.test.js` menyuntikkan fake Model, View dan Repository tanpa DOM. Jalankan `npm run test:mvp` (Node.js 18+; tidak membutuhkan npm install untuk test ini).

## 3. Vue 3 dengan pendekatan MVVM

```mermaid
flowchart LR
    V["View: template Blade + Vue"] <-->|v-model / v-on / interpolation| VM["ViewModel: data, computed, watch, methods"]
    VM -->|fetch| R["Repository / endpoint JSON"]
    R <--> API["Laravel /api/tickets"]
    R -->|data & meta| VM
    VM -->|reactive count / validation| V
```

`public/js/mvvm.js` mengatur form, filter, data tiket, loading/error, `canSave`, `titleLength`, `highPriorityCount` dan pagination; `resources/views/mvvm/index.blade.php` menggunakan binding. Jumlah tiket prioritas tinggi merupakan hitungan halaman yang sedang dimuat, bukan jumlah seluruh database. Form create hanya ditampilkan untuk mahasiswa dan endpoint tetap melindungi hak akses. Vue menggunakan template deklaratif, bukan klaim bahwa Vue wajib mengikuti MVVM formal.

## 4. ERD data aplikasi

```mermaid
erDiagram
    USERS ||--o{ TICKETS : pelapor
    USERS o|--o{ TICKETS : petugas
    CATEGORIES ||--o{ TICKETS : kategori
    TICKETS ||--o{ TICKET_EVENTS : riwayat
    USERS ||--o{ TICKET_EVENTS : pelaku
    USERS ||--o{ ALERTS : penerima
    TICKETS ||--o{ ALERTS : terkait
    USERS o|..o{ ACCESS_LOGS : referensi_logis
    USERS {
        integer id PK
        string name
        string email UK
        string username UK
        string password
        string role
        boolean active
        timestamp archived_at
        string archived_email
        string archived_username
    }
    CATEGORIES {
        integer id PK
        string name UK
    }
    TICKETS {
        integer id PK
        integer user_id FK
        integer category_id FK
        integer assignee_id FK
        string title
        text description
        string priority
        string status
        string location
        string attachment
        timestamp due_at
        timestamp resolved_at
        integer rating
        timestamp deleted_at
    }
    TICKET_EVENTS {
        integer id PK
        integer ticket_id FK
        integer user_id FK
        string label
        text message
        timestamp created_at
    }
    ALERTS {
        integer id PK
        integer user_id FK
        integer ticket_id FK
        string message
        timestamp read_at
    }
    ACCESS_LOGS {
        integer id PK
        integer user_id
        string role
        string method
        string route
        string target
        integer status
        timestamp created_at
    }
    SYSTEM_SETTINGS {
        integer id PK
        string site_name
        integer session_lifetime
        boolean expire_on_close
        integer sla_high
        integer sla_medium
        integer sla_low
        string announcement
    }
```

ERD di atas menampilkan entitas bisnis dan kolom utama, bukan seluruh kolom timestamp atau tabel internal Laravel (sessions, cache, jobs, migrations, password reset). `assignee_id` bisa null. `access_logs.user_id` adalah referensi logis, bukan foreign key. Tabel pengaturan independen menggunakan baris id=1. Arsip akun mempertahankan ID dan histori; email/username dilepas menggunakan alias internal. Backup mencakup data aplikasi serta lampiran privat yang direferensikan, tetapi tidak menyertakan sesi, token, APP_KEY atau kredensial Railway.

## 5. Alur status yang dikembangkan dari modul

```mermaid
stateDiagram-v2
    [*] --> open: Mahasiswa membuat
    open --> assigned: Admin menugaskan
    assigned --> in_progress: Petugas mulai
    in_progress --> resolved: Petugas memberi solusi
    resolved --> closed: Pelapor konfirmasi
    resolved --> reopened: Pelapor menolak solusi
    reopened --> in_progress: Petugas mulai kembali
    open --> withdrawn: Pelapor menarik (soft delete)
```

`withdrawn` pada diagram adalah konsekuensi soft delete, bukan nilai status database. Admin dapat mengalihkan tugas aktif kembali ke assigned. Jika akun petugas diarsipkan, penugasan aktif dilepas menjadi open; admin bisa mengonfirmasi tiket resolved dari pelapor yang telah diarsipkan. Penghapusan tiket tidak menghapus riwayat; status tidak boleh dilompati melalui CRUD biasa.

## 6. Perbandingan pola untuk pembahasan akademik

Laravel MVC mengelompokkan model data, pengendali permintaan, dan tampilan server. Route memilih controller; model Eloquent menyediakan query dan relasi; Blade menyusun HTML. Pola ini sesuai untuk portal utama yang memerlukan aturan akses dan validasi terpusat. Pada panel Backbone, pemisahan MVP dibuat lebih eksplisit: View bersifat pasif dan hanya menerima event atau menjalankan render. Presenter menentukan filter, pagination, urutan permintaan, serta kapan tampilan diperbarui. Model atau repository dapat diganti menggunakan fake sehingga logikanya dapat diuji tanpa DOM atau jaringan.

Panel Vue menggunakan pendekatan MVVM untuk membandingkan cara pembaruan antarmuka. Data dan metode menjadi state ViewModel, sedangkan template menggunakan v-model, interpolasi, v-on, dan computed. Jumlah tiket prioritas tinggi serta counter karakter dihitung secara reaktif. Berbeda dengan MVP yang memerlukan Presenter memanggil View secara eksplisit, perubahan state Vue memicu pembaruan tampilan secara otomatis. Ketiga implementasi tetap menggunakan Laravel dan sumber data SQLite yang sama; API menegakkan otorisasi dan validasi server. Dengan demikian, perbandingan berfokus pada pemisahan tanggung jawab, bukan pada pemilihan database maupun penggantian aturan bisnis. Frontend yang menyembunyikan menu atau memfilter hasil tidak menggantikan autentikasi, middleware, Policy, dan pembatasan query pada backend.

## Pembagian akses versi akhir

- Owner: hak administrasi lama, konfigurasi sistem, backup/restore, log, dan portal akademik.
- Admin: pengelolaan mahasiswa/petugas, tiket, kategori dan laporan operasional. Tidak mengelola Owner, Admin lain maupun Dosen.
- Dosen: portal akademik, dokumen dan demo sesi fiktif; tidak mengakses data tiket asli.
- Mahasiswa dan Petugas: akses mengikuti kepemilikan dan penugasan.

Demo akademik menggunakan controller Laravel dan model Eloquent Ticket pada koneksi SQLite in-memory terpisah; snapshot hanya berada di sesi. Panel Backbone dan Vue memakai komponen yang sama dengan panel operasional tetapi endpoint berbeda. Diagram ERD lengkap menggambarkan aplikasi operasional. Laboratorium hanya membuat tabel tiket latihan minimal; scope dan TicketPolicy yang digunakan adalah kode aktual.

## Pengayaan terbaru

- Audit events merupakan tabel riwayat terpisah; menyimpan aktor, jenis operasi, target dan perubahan yang disaring, dibatasi 5.000 event terbaru.
- Owner MFA merupakan tabel registrasi terpisah: secret terenkripsi dengan APP_KEY, hash recovery code, dan langkah waktu terakhir. Tidak termasuk paket backup yang dapat dipindah antarinstalasi.
- Koneksi SQLite latihan selalu in-memory dan dibuat eksplisit, tidak mengubah koneksi database utama; hanya Owner/Dosen boleh mengakses route akademik.

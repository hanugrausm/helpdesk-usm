# Kontrak API tiket (pertemuan 7)

Base URL: URL deployment Helpdesk atau `http://127.0.0.1:8000` saat demo lokal. Ketiga endpoint berikut berada di `routes/web.php` dengan prefix `/api` dan menggunakan sesi web Laravel (cookie). Header `Accept: application/json` diperlukan untuk respons error JSON. POST dari browser memakai `Content-Type: application/json` dan `X-CSRF-TOKEN` dari meta csrf-token halaman login/terautentikasi. Tidak menggunakan bearer token.

| Method | Endpoint | Role | Respons sukses |
|---|---|---|---|
| GET | /api/tickets | Owner, Admin, Petugas, Mahasiswa | 200, data + meta pagination |
| GET | /api/tickets/{ticket} | Akun aktif yang berhak atas objek | 200, data |
| POST | /api/tickets | Mahasiswa | 201, data |

Owner dan Admin melihat semua tiket yang tidak dihapus secara lunak (termasuk yang resolved/closed); Petugas hanya tiket yang ditugaskan; Mahasiswa hanya tiket miliknya. Pemeriksaan daftar berada di `scopeVisibleTo`; detail di TicketPolicy. Parameter `user_id` yang dikirim client tidak menentukan pelapor; server menggunakan sesi. Endpoint update/status tidak disediakan melalui API ini; perubahan dilakukan pada route web dengan validasi dan workflow.

## GET /api/tickets

Parameter query semuanya opsional, dapat dikombinasikan dengan AND.

| Parameter | Nilai |
|---|---|
| q | kata pencarian judul atau nomor/ID tiket, maksimum 120 karakter |
| category_id | ID kategori yang ada |
| status | open, assigned, in_progress, resolved, reopened, closed |
| priority | low, medium, high |
| scope | active, late, unassigned |
| page | integer 1–1000000, default 1 |

Pagination 10 record per halaman, terbaru berdasarkan created_at lalu id. Filter berlaku sebelum pagination. Scope late adalah tiket berstatus aktif yang melewati due_at; scope unassigned adalah tiket aktif tanpa assignee.

Contoh: `GET /api/tickets?status=open&priority=high&page=1`.

Contoh ilustratif (ID, tanggal nomor, URL, dan jumlah menyesuaikan data aktual):

```json
{
  "data": [
    {
      "id": 37,
      "title": "Wi-Fi lab tidak tersambung",
      "description": "Koneksi terputus selama praktikum.",
      "priority": "high",
      "status": "open",
      "category_id": 1,
      "number": "HD-2612-0037",
      "category": "Jaringan",
      "status_label": "Menunggu",
      "priority_label": "Tinggi",
      "url": "http://127.0.0.1:8000/tickets/37"
    }
  ],
  "meta": {
    "current_page": 1,
    "last_page": 1,
    "total": 1
  }
}
```

Tidak ada hasil: data berisi array kosong; meta.total=0.

## GET /api/tickets/{ticket}

Contoh `GET /api/tickets/37`. HTTP 200 dengan objek `{"data":{...}}` memiliki field tiket yang sama dengan item daftar, tanpa meta. HTTP 403 jika tiket milik pengguna lain yang tidak boleh diakses; HTTP 404 apabila ID tidak ada atau tiket dihapus secara lunak.

## POST /api/tickets

Contoh body JSON:

```json
{
  "title": "Wi-Fi lab tidak tersambung",
  "description": "Koneksi terputus selama praktikum.",
  "category_id": 1,
  "priority": "high",
  "location": "Lab 2"
}
```

Validasi: title 5–120 karakter, description 10–2000 karakter, category_id harus ada, priority low/medium/high, location opsional maksimal 100 karakter. Lampiran opsional melalui multipart file (JPEG/PNG/PDF maks. 4 MB); frontend Vue mengirim JSON tanpa lampiran. Field status dan assignee_id dilarang pada create. HTTP 201 mengembalikan `{"data":{...}}` dengan status open dan ID baru.

## Error

| Status | Kondisi |
|---|---|
| 401 | Belum login, Accept JSON; sesi tidak sah |
| 403 | Role tidak diizinkan, akses objek ditolak atau proteksi request menolak |
| 404 | Tiket tidak tersedia atau sudah ditarik |
| 419 | Token/session browser tidak valid pada request mutasi (tergantung jalur proteksi request) |
| 422 | Data/filter invalid, object errors berdasarkan field |

Contoh ilustratif HTTP 422:

```json
{
  "message": "Data yang diberikan tidak valid.",
  "errors": {
    "priority": ["Prioritas harus berupa nilai yang diizinkan."]
  }
}
```

Contoh pengujian dari console browser lokal (login terlebih dahulu sebagai mahasiswa fiktif, gunakan kategori sah dari form):

```js
const token = document.querySelector('meta[name="csrf-token"]').content;
const response = await fetch('/api/tickets?status=open&priority=high&page=1', {
  headers: {Accept: 'application/json'}
});
console.log(response.status, await response.json());
// Untuk menguji validasi tanpa membuat data:
const invalid = await fetch('/api/tickets', {
  method: 'POST',
  headers: {Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token},
  body: JSON.stringify({title: 'abc', description: 'Koneksi tidak bisa digunakan.', category_id: 1, priority: 'urgent'})
});
console.log(invalid.status, await invalid.json());
```

Pengujian otomatis dapat dijalankan dengan `php artisan test --filter=TicketFeatureTest`. Jangan menguji mutasi pada database produksi untuk tugas; gunakan data fiktif lokal.

## API demo akademik

Owner dan Dosen dapat mengakses GET/POST /akademik/demo/api. Data diolah dengan Eloquent pada SQLite in-memory terpisah lalu snapshot disimpan dalam sesi, maksimal 30 tiket (termasuk yang ditarik). GET menggunakan q, status, priority dan page; POST memvalidasi kategori contoh (1–3), judul, deskripsi, prioritas dan menolak status, assignee_id serta user_id yang dikirim. Dosen tidak dapat mengakses API tiket asli. Reset melalui portal menghapus hanya data demo dalam sesi.

### Playground CRUD dan workflow

| Method | Endpoint demo | Fungsi |
|---|---|---|
| GET | /akademik/demo/api | Search, filter, pagination |
| GET | /akademik/demo/api/{id} | Detail sesuai aktor |
| POST | /akademik/demo/api | Buat tiket mahasiswa |
| PUT | /akademik/demo/api/{id} | Ubah tiket menunggu oleh pemilik |
| DELETE | /akademik/demo/api/{id} | Soft delete oleh pemilik saat menunggu (204) |
| PATCH | /akademik/demo/api/{id} | assign, start, resolve, close, reopen |

Parameter actor pada demo saja: alya, bima, admin, petugas (default alya). Tidak mengubah autentikasi. Request mutasi membutuhkan CSRF; role Dosen/Owner dari sesi asli wajib. Aksi resolve memerlukan solution 10–2000 karakter. Akses lintas pemilik menghasilkan 403; tiket yang ditarik 404; validasi gagal 422. API operasional tidak menerima actor untuk memalsukan identitas.

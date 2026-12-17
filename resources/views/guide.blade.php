@extends('layouts.app')
@section('title','Pusat bantuan')
@section('content')
<div class="heading"><div><h1>Pusat bantuan</h1><p>Panduan singkat untuk kendala TI kampus.</p></div>
@if(auth()->user()->role==='mahasiswa')<a class="btn primary" href="{{ route('tickets.create') }}"><i aria-hidden="true" class="icon-plus"></i>Buat tiket</a>@endif</div>
<div class="card stack narrow">
@foreach([
'Wi-Fi terhubung, tetapi internet tidak berjalan'=>'Matikan dan nyalakan kembali Wi-Fi. Buka peramban untuk melihat apakah halaman masuk jaringan muncul. Jika tetap gagal, catat nama jaringan, gedung, ruangan, dan jam kejadian.',
'Proyektor tidak menampilkan gambar'=>'Pastikan sumber masukan sesuai dengan kabel yang digunakan. Di Windows, tekan Windows + P dan pilih Duplikat. Jika layar masih kosong, sertakan nomor ruang dalam laporan.',
'Akun kampus tidak dapat diakses'=>'Periksa penulisan alamat email dan tombol Caps Lock. Gunakan menu pemulihan akun resmi. Jangan kirim kata sandi atau kode verifikasi dalam tiket.',
'KRS gagal tersimpan'=>'Periksa periode pengisian dan pesan validasi yang muncul. Catat kode mata kuliah dan waktu kejadian. Tutupi informasi pribadi sebelum melampirkan tangkapan layar.',
'Kapan tiket selesai?'=>'Target saat ini: prioritas tinggi '.\App\Models\Ticket::slaHours('high').' jam, sedang '.\App\Models\Ticket::slaHours('medium').' jam, rendah '.\App\Models\Ticket::slaHours('low').' jam. Lihat tenggat yang tersimpan di detail tiket.',
'Solusi belum berhasil'=>'Buka detail tiket dengan status Menunggu konfirmasi. Pilih Masih bermasalah, tulis alasan, lalu pilih Buka kembali. Tiket akan kembali ke antrean penanganan.',
] as $question=>$answer)
    <details><summary>{{ $question }}</summary><p>{{ $answer }}</p></details>
@endforeach
</div>
@endsection

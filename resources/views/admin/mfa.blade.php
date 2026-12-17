@extends('layouts.app')
@section('title','Keamanan 2FA')
@section('content')
<div class="academic-home"><div class="heading"><div><h1>Keamanan 2FA</h1><p>Verifikasi tambahan akun Owner</p></div><span class="badge {{ $enabled?'resolved':'open' }}">{{ $enabled?'Aktif':'Belum aktif' }}</span></div>
@if(!$enabled)
<section class="card stack narrow"><h2>Aktifkan authenticator</h2>
<ol class="lab-steps"><li>Buka aplikasi authenticator pilihanmu di HP.</li><li>Tambah akun dengan metode input kunci manual. Pilih jenis time-based (TOTP), 6 digit, 30 detik.</li><li>Masukkan kunci berikut. Jangan bagikan kunci ini kepada siapa pun.</li></ol>
<div class="mfa-secret"><code>{{ $secret }}</code></div><small>Kunci setup berlaku 10 menit. Setelah aktivasi, simpan kode pemulihan secara offline.</small>
<form class="stack" method="post" action="{{ route('admin.mfa.enable') }}">@csrf
<label>Password Owner saat ini<input type="password" name="current_password" autocomplete="current-password" required></label>
<label>Kode authenticator<input name="code" type="password" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="[0-9]{6}" required></label>
<button class="btn primary">Aktifkan 2FA</button></form>
</section>
@else
<section class="card stack narrow"><h2>2FA aktif</h2><p>Setiap login dengan akun ini membutuhkan kode authenticator atau satu kode pemulihan. Kode yang sudah digunakan tidak diterima kembali.</p><p>Jika HP hilang, gunakan kode pemulihan yang pernah disimpan. Kunci tidak ditampilkan lagi.</p>
<form method="post" action="{{ route('admin.mfa.disable') }}" class="stack" data-confirm="Nonaktifkan perlindungan 2FA?" data-confirm-title="Nonaktifkan 2FA">@csrf @method('DELETE')
<label>Password saat ini<input type="password" name="current_password" autocomplete="current-password" required></label>
<label>Kode authenticator atau pemulihan<input type="password" name="code" autocomplete="one-time-code" maxlength="40" required></label>
<button class="btn danger-text">Nonaktifkan 2FA</button></form></section>
@endif
<div class="flash info">2FA bersifat opsional. Pemulihan backup mengakhiri semua sesi dan menghapus registrasi 2FA karena kunci terikat instalasi. Aktifkan kembali setelah restore.</div>
</div>
@endsection

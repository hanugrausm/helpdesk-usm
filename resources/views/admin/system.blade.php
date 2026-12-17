@extends('layouts.app')
@section('title','Pengaturan sistem')
@section('content')
<div class="heading">
    <div><h1>Pengaturan sistem</h1><p>Kelola konfigurasi layanan dan cadangan data Helpdesk.</p></div>
</div>
<section class="card stack">
    <div class="system-section">
        <span class="section-icon"><i class="icon-settings" aria-hidden="true"></i></span>
        <div><h2>Konfigurasi layanan</h2><p>Pengaturan tersimpan di database dan berlaku pada permintaan berikutnya.</p></div>
    </div>
    <form class="stack" method="post" action="{{ route('admin.system.update') }}" data-confirm="Simpan perubahan pengaturan sistem? Pengaturan baru akan berlaku saat halaman berikutnya dimuat." data-confirm-title="Simpan pengaturan" data-confirm-label="Simpan perubahan" data-confirm-tone="primary">
        @csrf @method('PUT')
        <div class="system-fields">
            <label>Nama website<input name="site_name" required maxlength="70" value="{{ old('site_name', $settings['site_name']) }}"></label>
            <label>Durasi sesi tanpa aktivitas (menit)<input type="number" name="session_lifetime" min="5" max="10080" required value="{{ old('session_lifetime', $settings['session_lifetime']) }}"><small>5–10.080 menit (maks. 7 hari).</small></label>
            <label>Berakhir saat browser ditutup<select name="expire_on_close"><option value="1" @selected((int)old('expire_on_close',$settings['expire_on_close'])===1)>Ya, akhiri sesi</option><option value="0" @selected((int)old('expire_on_close',$settings['expire_on_close'])===0)>Tidak, pertahankan sesi</option></select><small>Pemulihan sesi browser mungkin tetap mempertahankan cookie.</small></label>
            <label>Pengumuman layanan<textarea name="announcement" maxlength="250" rows="2" placeholder="Kosongkan jika tidak ada pengumuman">{{ old('announcement',$settings['announcement']) }}</textarea></label>
        </div>
        <div>
            <h2>Target penanganan (SLA)</h2><p class="system-note">Dalam jam kalender. Berlaku untuk tiket baru, perubahan prioritas, atau tiket yang dibuka kembali; tenggat tiket lama tidak diubah otomatis.</p>
        </div>
        <div class="system-fields three">
            <label>Prioritas tinggi (jam)<input name="sla_high" type="number" min="1" max="720" required value="{{ old('sla_high',$settings['sla_high']) }}"></label>
            <label>Prioritas sedang (jam)<input name="sla_medium" type="number" min="1" max="720" required value="{{ old('sla_medium',$settings['sla_medium']) }}"></label>
            <label>Prioritas rendah (jam)<input name="sla_low" type="number" min="1" max="720" required value="{{ old('sla_low',$settings['sla_low']) }}"></label>
        </div>
        <div><button class="btn primary"><i class="icon-save" aria-hidden="true"></i>Simpan pengaturan</button></div>
    </form>
</section>
<div class="system-panels">
    <section class="card stack">
        <div class="system-section">
            <span class="section-icon teal"><i class="icon-database-backup" aria-hidden="true"></i></span>
            <div><h2>Backup data</h2><p>Unduh database aplikasi dan lampiran tiket dalam file terenkripsi.</p></div>
        </div>
        <ul class="system-list">
            <li><i class="icon-check-circle" aria-hidden="true"></i>Akun, arsip, tiket, aktivitas, kategori, notifikasi, dan pengaturan</li>
            <li><i class="icon-check-circle" aria-hidden="true"></i>Lampiran privat yang terkait dengan tiket</li>
            <li><i class="icon-shield-check" aria-hidden="true"></i>Sesi login dan token pemulihan tidak disalin</li>
        </ul>
        <form class="stack" method="post" action="{{ route('admin.system.backup') }}">
            @csrf
            <label>Password akun Owner saat ini<input type="password" name="current_password" autocomplete="current-password" required></label>
            @if(app(\App\Services\OwnerMfa::class)->enabled(auth()->id()))<label>Kode 2FA atau pemulihan<input type="password" name="code" maxlength="40" autocomplete="one-time-code" required></label>@endif
            <label>Passphrase cadangan<input type="password" name="password" minlength="12" maxlength="128" autocomplete="new-password" required><small>Minimal 12 karakter; simpan secara terpisah agar file bisa dipulihkan.</small></label>
            <label>Ulangi passphrase<input type="password" name="password_confirmation" minlength="12" maxlength="128" autocomplete="new-password" required></label>
            <button class="btn primary"><i class="icon-download" aria-hidden="true"></i>Unduh backup (.hdb)</button>
        </form>
        <small>Batas 12 MiB data paket dan 20.000 baris; backup yang melebihi kapasitas ditolak, bukan dipotong.</small>
    </section>
    <section class="card stack">
        <div class="system-section">
            <span class="section-icon amber"><i class="icon-database-arrow-up" aria-hidden="true"></i></span>
            <div><h2>Pemulihan data</h2><p>Impor file .hdb yang berasal dari versi Helpdesk yang kompatibel.</p></div>
        </div>
        <div class="system-warning"><i class="icon-alert-triangle" aria-hidden="true"></i><div><strong>Data aktif akan diganti</strong><p>Data yang dibuat setelah backup akan hilang dari database aktif. Unduh backup terbaru dahulu. Semua pengguna akan keluar setelah pemulihan.</p></div></div>
        <form class="stack" method="post" action="{{ route('admin.system.restore') }}" enctype="multipart/form-data" data-confirm="Pemulihan akan mengganti database dan lampiran aktif dengan isi backup. Semua sesi login berakhir. Yakin ingin melanjutkan?" data-confirm-title="Pulihkan data cadangan" data-confirm-label="Ya, pulihkan data" data-confirm-tone="danger">
            @csrf
            <label>File backup<input type="file" name="backup_file" accept=".hdb,application/octet-stream" required></label>
            <label>Passphrase cadangan<input name="password" type="password" minlength="12" maxlength="128" autocomplete="off" required></label>
            <label>Password akun Owner saat ini<input type="password" name="current_password" autocomplete="current-password" required></label>
            @if(app(\App\Services\OwnerMfa::class)->enabled(auth()->id()))<label>Kode 2FA atau pemulihan<input type="password" name="code" maxlength="40" autocomplete="one-time-code" required></label>@endif
            <label>Ketik PULIHKAN<input name="confirmation" required placeholder="PULIHKAN" autocomplete="off"></label>
            <label class="system-check"><input type="checkbox" name="acknowledgement" value="1" required><span>Saya telah menyimpan backup terbaru dan memahami data saat ini akan diganti.</span></label>
            <button class="btn danger-solid"><i class="icon-rotate-ccw" aria-hidden="true"></i>Pulihkan backup</button>
        </form>
    </section>
</div>
@endsection

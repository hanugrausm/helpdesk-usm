@extends('layouts.app')
@section('title','System Health')
@section('content')
<div class="academic-home">
<div class="heading"><div><h1>System Health</h1><p>Pemeriksaan lokal pada service saat ini</p></div><a class="btn" href="{{ route('admin.health') }}">Segarkan</a></div>
<div class="academic-grid">
<section class="card stack"><h2>Database</h2><span class="badge {{ $dbOk?'resolved':'reopened' }}">{{ $dbOk?'Terhubung':'Pemeriksaan gagal' }}</span><p>Ukuran SQLite: {{ $dbSize===null?'Tidak tersedia':number_format($dbSize/1048576,2).' MiB' }}</p>@foreach($counts as $table=>$count)<div class="spread"><span>{{ $table }}</span><strong>{{ number_format($count) }}</strong></div>@endforeach</section>
<section class="card stack"><h2>Penyimpanan</h2><div class="spread"><span>Folder lampiran</span><strong>{{ $writable?'Dapat ditulis':'Periksa izin' }}</strong></div><div class="spread"><span>Ruang tersedia (filesystem)</span><strong>{{ $diskFree===null?'Tidak tersedia':number_format($diskFree/1048576,1).' MiB' }}</strong></div><div class="spread"><span>Total filesystem</span><strong>{{ $diskTotal===null?'Tidak tersedia':number_format($diskTotal/1048576,1).' MiB' }}</strong></div><small>Angka filesystem bukan kuota penggunaan atau saldo Railway.</small></section>
<section class="card stack"><h2>Runtime</h2><div class="spread"><span>Laravel</span><strong>{{ $laravel }}</strong></div><div class="spread"><span>PHP</span><strong>{{ $php }}</strong></div><div class="spread"><span>Session driver</span><strong>{{ $session }}</strong></div></section>
<section class="card stack"><h2>Pemeriksaan</h2><p>Waktu lokal server: {{ now()->format('d/m/Y H:i:s') }}</p><p>Panel tidak memperlihatkan APP_KEY, environment, kata sandi, atau konfigurasi rahasia. Bukan pemantauan eksternal atau jaminan uptime website.</p></section>
</div></div>
@endsection

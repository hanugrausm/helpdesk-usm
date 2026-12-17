@extends('layouts.app')
@section('title','Interactive Testing Lab')
@section('content')
<div class="academic-home" id="lab" data-endpoint="{{ route('academic.api') }}">
<div class="heading"><div><h1>Interactive Testing Lab</h1><p>CRUD Eloquent · Policy · API Playground</p></div><a class="btn" href="{{ route('academic.index') }}">Kembali ke portal</a></div>
<div class="flash info">Database SQLite in-memory terpisah pada setiap request. Data latihan disimpan sebagai snapshot dalam sesi Anda. Pilihan peran di bawah hanya simulasi fiktif; akun yang login tidak berubah.</div>
<div class="academic-grid">
<section class="card stack">
    <h2>Request API latihan</h2>
    <label>Peran latihan<select id="lab-actor">@foreach($actors as $key=>$actor)<option value="{{ $key }}">{{ $actor[2] }}</option>@endforeach</select></label>
    <label>Operasi<select id="lab-operation">
        <option value="list">GET · Daftar tiket</option><option value="detail">GET · Detail tiket</option>
        <option value="create">POST · Buat tiket</option><option value="update">PUT · Ubah tiket</option><option value="delete">DELETE · Tarik tiket</option>
        @foreach(['assign'=>'Admin menugaskan','start'=>'Petugas memulai','resolve'=>'Petugas memberi solusi','close'=>'Mahasiswa menutup','reopen'=>'Mahasiswa membuka kembali'] as $key=>$label)<option value="{{ $key }}">PATCH · {{ $label }}</option>@endforeach
    </select></label>
    <div id="lab-id-group"><label>ID tiket<input id="lab-id" type="number" min="1" max="99999" value="3"></label></div>
    <div id="lab-filter" class="stack">
      <label>Cari judul<input id="lab-query" maxlength="120"></label>
      <label>Status<select id="lab-status"><option value="">Semua</option>@foreach(\App\Models\Ticket::STATES as $k=>$v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></label>
      <label>Prioritas<select id="lab-priority"><option value="">Semua</option>@foreach(\App\Models\Ticket::PRIORITIES as $k=>$v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></label>
    </div>
    <div id="lab-fields" class="stack">
        <label>Judul<input id="lab-title" maxlength="120" value="Koneksi jaringan tidak stabil"></label>
        <label>Kategori<select id="lab-category">@foreach($categories as $category)<option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach</select></label>
        <label>Prioritas<select id="lab-new-priority">@foreach(\App\Models\Ticket::PRIORITIES as $k=>$v)<option value="{{ $k }}" @selected($k==='high')>{{ $v }}</option>@endforeach</select></label>
        <label>Deskripsi<textarea id="lab-description" rows="3" maxlength="2000">Koneksi perangkat latihan terputus saat perkuliahan.</textarea></label>
    </div>
    <div id="lab-solution-group"><label>Solusi<textarea id="lab-solution" rows="3" maxlength="2000">Koneksi latihan telah diperiksa dan dipulihkan.</textarea></label></div>
    <button class="btn primary" type="button" id="lab-send">Kirim request</button>
    <small>Untuk menguji 422, gunakan judul di bawah lima karakter. Untuk 403, pilih Bima dan detail tiket 3.</small>
</section>
<section class="card stack academic-document">
    <h2>Response API</h2><p id="lab-result" role="status">Belum ada request.</p>
    <h3>Request</h3><pre id="lab-request">-</pre>
    <h3>Response JSON</h3><pre id="lab-response">-</pre>
    <div class="flash info">Data latihan yang dibuat oleh Alya juga terlihat di demo MVC, MVP, dan MVVM.</div>
</section>
</div>
<section class="card stack"><h2>Urutan percobaan workflow</h2><ol class="lab-steps">
<li>Alya · buat tiket; salin ID pada respons.</li><li>Bima · detail ID tersebut (403).</li><li>Alya · ubah tiket saat menunggu.</li><li>Admin · tugaskan petugas.</li><li>Petugas · mulai, kemudian beri solusi.</li><li>Alya · tutup atau buka kembali tiket.</li><li>Alya · buat tiket lain lalu tarik; detail berikutnya 404.</li></ol>
<form method="post" action="{{ route('academic.reset') }}" data-confirm="Reset semua tiket latihan?">@csrf @method('DELETE')<button class="btn">Reset laboratorium</button></form></section>
</div>
<script src="{{ asset('js/academic-lab.js') }}" defer></script>
@endsection

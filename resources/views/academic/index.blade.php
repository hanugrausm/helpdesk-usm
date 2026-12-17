@extends('layouts.app')
@section('title','Portal akademik')
@section('content')
<div class="academic-home">
<div class="heading"><div><h1>Portal akademik</h1><p>Helpdesk USM · Pemrograman Framework · Semester 4</p></div></div>
<section class="card stack">
    <h2>Selamat datang, {{ auth()->user()->name }}</h2>
    <p>Evaluasi penerapan MVC, MVP, dan MVVM, dokumentasi sistem, serta hasil pengujian proyek.</p>
    <div class="flash info">Demo menggunakan SQLite in-memory terpisah dengan snapshot data fiktif dalam sesi login. Pengguna, tiket asli, dan konfigurasi server tidak dapat diubah dari portal.</div>
</section>
<section class="stats academic-stats">
    <a class="card metric" href="{{ route('academic.document',['page'=>'pengujian']) }}"><div><span>PHPUnit</span><b>{{ $results['phpunit']['passed'] }}/{{ $results['phpunit']['passed'] }}</b><small>{{ $results['phpunit']['assertions'] }} assertions</small></div><i class="icon-circle-check-big tile green"></i></a>
    <a class="card metric" href="{{ route('academic.document',['page'=>'pengujian']) }}"><div><span>Fake View MVP</span><b>{{ $results['presenter']['passed'] }}/{{ $results['presenter']['passed'] }}</b><small>Node.js</small></div><i class="icon-code tile blue"></i></a>
    <a class="card metric" href="{{ route('academic.document',['page'=>'pengujian']) }}"><div><span>Skenario modul</span><b>{{ count($results['module_scenarios']) }}/16</b><small>Browser dan HTTP lokal</small></div><i class="icon-circle-check-big tile green"></i></a>
</section>
<p class="academic-note">Hasil pengujian terdokumentasi pada {{ $results['tested_date_wib'] }}, bukan pengujian otomatis ulang di server produksi.</p>
<section class="card stack" data-academic-checks data-endpoint="{{ route('academic.api') }}" data-production="{{ route('api.tickets.index') }}" data-system="{{ route('admin.system') }}" data-restricted="{{ auth()->user()->role==='dosen'?'yes':'no' }}">
    <div class="spread"><div><h2>Uji langsung</h2><p>Periksa API latihan, filter, validasi, dan pembatasan akses sesuai role login. Tidak ada penulisan tiket produksi.</p></div><button type="button" class="btn primary">Jalankan uji</button></div>
    <ul class="academic-checks" aria-live="polite"></ul>
</section>
<h2>Materi & demonstrasi</h2>
<div class="academic-grid">
@foreach([
    ['Interactive Testing Lab','CRUD, workflow antar-role dan API Playground','academic.lab',[]],
    ['Rubrik penilaian','Simulasi skor berbobot sesuai modul','academic.rubric',[]],
    ['Changelog','Riwayat pengembangan project','academic.document',['page'=>'changelog']],
    ['MVC','Laravel · routing, controller, Blade','academic.mvc',[]],
    ['MVP','Backbone.js · Presenter dan filter','academic.mvp',[]],
    ['MVVM','Vue.js · binding, computed, dan form','academic.mvvm',[]],
    ['Arsitektur & ERD','Diagram pola dan relasi database','academic.document',['page'=>'arsitektur']],
    ['Dokumentasi API','Endpoint, validasi dan contoh JSON','academic.document',['page'=>'api']],
    ['Hasil pengujian','Matriks 16 skenario dan bukti','academic.document',['page'=>'pengujian']],
    ['Panduan demonstrasi','Alur demonstrasi dan bahan evaluasi','academic.document',['page'=>'panduan']],
] as [$label,$desc,$route,$params])
<a class="card academic-link" href="{{ route($route,$params) }}"><div><h3>{{ $label }}</h3><p>{{ $desc }}</p></div><i class="icon-chevron-right" aria-hidden="true"></i></a>
@endforeach
</div>
<section class="card stack">
    <div class="spread"><div><h2>Data latihan</h2><p>Reset semua tiket latihan pada sesi ini tanpa menyentuh database layanan.</p></div>
    <form method="post" action="{{ route('academic.reset') }}" data-confirm="Reset data latihan ke tiga tiket contoh?" data-confirm-title="Reset demo">@csrf @method('DELETE')<button class="btn">Reset demo</button></form></div>
</section>
</div>
<script src="{{ asset('js/academic-checks.js') }}" defer></script>
@endsection

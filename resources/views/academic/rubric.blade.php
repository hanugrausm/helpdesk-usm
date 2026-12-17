@extends('layouts.app')
@section('title','Rubrik penilaian')
@section('content')
<div class="academic-home">
<div class="heading"><div><h1>Rubrik penilaian</h1><p>Modul Pemrograman Framework · D.2 · Halaman 35</p></div><a class="btn" href="{{ route('academic.index') }}">Kembali ke portal</a></div>
<div class="flash info">Lembar simulasi penilaian. Pilih tingkat pencapaian sesuai penilaian Anda. Skor tidak disimpan sebagai nilai resmi.</div>
<section class="card stack" id="rubric">
@foreach([
['CRUD dan aturan data',25,'CRUD, validasi negatif, alur tiket','academic.lab'],
['Autentikasi & keamanan',20,'Dua akun, policy, HTTP 403 dan CSRF','academic.lab'],
['MVC Laravel',15,'Routing, controller, Eloquent, Blade','academic.mvc'],
['MVP eksplisit',10,'Presenter, fake view, filter','academic.mvp'],
['MVVM pedagogis',10,'Vue state, binding, computed, API','academic.mvvm'],
['Pengujian',10,'Baseline, tambahan, dan skenario manual','academic.index'],
['Dokumentasi & reproduksi',10,'README, API, ERD, instalasi baru','academic.index'],
] as [$title,$weight,$evidence,$route])
<div class="rubric-row"><div><h3>{{ $title }} <small>· {{ $weight }}%</small></h3><p>{{ $evidence }}</p><a href="{{ route($route) }}">Lihat bukti</a></div><label>Tingkat pencapaian<select data-weight="{{ $weight }}"><option value="">Belum dinilai</option>@foreach([0=>'0 · Tidak ada bukti',1=>'1 · Tidak berjalan',2=>'2 · Sebagian',3=>'3 · Kekurangan kecil',4=>'4 · Lengkap dan mampu dijelaskan'] as $k=>$v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></label></div>
@endforeach
<div class="flash info" aria-live="polite" id="rubric-total">Belum dinilai · 0/7 aspek</div>
<button type="button" class="btn" id="rubric-reset">Reset penilaian</button>
</section>
</div>
<script src="{{ asset('js/rubric.js') }}" defer></script>
@endsection

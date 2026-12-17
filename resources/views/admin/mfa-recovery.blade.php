@extends('layouts.app')
@section('title','Kode pemulihan')
@section('content')
<div class="academic-home"><div class="heading"><h1>2FA berhasil diaktifkan</h1></div>
<section class="card stack narrow"><h2>8 kode pemulihan sekali pakai</h2><p>Simpan secara offline sekarang. Kode ini hanya diperlihatkan satu kali, tidak tercatat di audit dan tidak dapat ditampilkan ulang.</p>
@foreach($codes as $code)<div class="mfa-secret"><code>{{ $code }}</code></div>@endforeach
<a href="{{ route('admin.mfa') }}" class="btn primary">Sudah disimpan</a></section></div>
@endsection

@extends('layouts.app')
@section('title','Akses ditolak')
@section('content')
<section class="card stack narrow"><h1>Akses ditolak</h1><p>Anda tidak memiliki izin untuk membuka data atau menjalankan tindakan ini.</p><a class="text-link" href="{{ url('/') }}">Kembali ke beranda</a></section>
@endsection

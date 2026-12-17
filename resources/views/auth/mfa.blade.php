@extends('layouts.app')
@section('title','Verifikasi dua faktor')
@section('content')
<div class="mfa-login"><section class="card stack narrow">@include('partials.brand')
<h1>Verifikasi dua faktor</h1><p>Masukkan kode 6 digit dari authenticator atau kode pemulihan sekali pakai. Jika baru mengaktifkan 2FA, tunggu kode berikutnya.</p>
@include('partials.flash')
<form method="post" action="{{ route('mfa.verify') }}" class="stack">@csrf
<label>Kode verifikasi<input type="password" name="code" maxlength="40" autocomplete="one-time-code" autofocus required></label>
<button class="btn primary">Verifikasi & masuk</button></form>
<a class="text-link" href="{{ route('login') }}">Kembali ke login</a>
</section></div>
@endsection

@extends('layouts.app')
@section('title','Masuk')
@section('content')
<main class="login">
    <section class="poster">
        @include('partials.brand')
        <div class="art" aria-hidden="true">
            <div class="orbit"></div><div class="orbit inner"></div>
            <i aria-hidden="true" class="icon-sparkle star"></i><i aria-hidden="true" class="icon-sparkles star second"></i>
            <div class="stub rear"></div>
            <div class="stub front">
                <i aria-hidden="true" class="icon-headset"></i><div><b></b><b></b><b></b></div><span></span>
            </div>
            <i aria-hidden="true" class="icon-check done"></i>
        </div>
        <div class="pitch"><h1>Layanan TI kampus<br>di satu tempat.</h1><p>Laporkan kendala, ikuti perkembangan tiket, dan diskusikan solusi bersama tim TI USM.</p></div>
    </section>
    <section class="login-form">
        <div>
            <div class="compact-brand">@include('partials.brand')</div>
            <h1>Selamat datang</h1><p>Masuk menggunakan username atau email akun {{ config('app.name') }}.</p>
            @include('partials.flash')
            <form method="post" action="{{ route('login.store') }}" class="stack">
                @csrf
                <label>Username atau email<div class="input-icon"><i aria-hidden="true" class="icon-mail"></i><input type="text" name="login" value="{{ old('login') }}" placeholder="Username atau alamat email" maxlength="180" autocomplete="username" required autofocus></div></label>
                <label>Kata sandi<div class="input-icon"><i aria-hidden="true" class="icon-lock-keyhole"></i><input id="pass" type="password" name="password" autocomplete="current-password" placeholder="Kata sandi Anda" required><button type="button" id="reveal" aria-label="Tampilkan kata sandi"><i aria-hidden="true" class="icon-eye"></i></button></div></label>
                <button class="btn primary">Masuk <i aria-hidden="true" class="icon-arrow-right"></i></button>
            </form>
            <small>Jika belum memiliki akun atau lupa kata sandi, hubungi administrator TI kampus.</small>
        </div>
    </section>
</main>
@endsection

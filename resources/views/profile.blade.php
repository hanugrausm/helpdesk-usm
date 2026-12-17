@extends('layouts.app')
@section('title','Profil')
@section('content')
<div class="heading"><h1>Profil saya</h1></div>
<form method="post" action="{{ route('profile.update') }}" class="card stack narrow">@csrf @method('PUT')
    <div><h2>{{ auth()->user()->roleName() }}</h2><p>{{ auth()->user()->email }}</p></div>
    <label>Nama<input name="name" required maxlength="90" value="{{ old('name',auth()->user()->name) }}"></label>
    <label>Username<input name="username" required minlength="1" maxlength="40" pattern="[A-Za-z0-9_.\-]+" value="{{ old('username',auth()->user()->username) }}"></label>
    @if(auth()->user()->role==='mahasiswa')<label>Program studi<input name="program_studi" maxlength="100" value="{{ old('program_studi',auth()->user()->program_studi) }}"></label>@endif
    <details @if($errors->any()) open @endif><summary>Ubah kata sandi</summary>
        <div class="stack"><label>Kata sandi saat ini<input type="password" name="current_password" autocomplete="current-password"></label>
            <label>Kata sandi baru<input minlength="8" maxlength="72" type="password" name="password" autocomplete="new-password"></label>
            <label>Ulangi kata sandi baru<input type="password" name="password_confirmation" autocomplete="new-password"></label>
        </div>
    </details>
    <div><button class="btn primary">Simpan profil</button></div>
</form>
@endsection

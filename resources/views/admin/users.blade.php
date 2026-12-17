@extends('layouts.app')
@section('title','Pengguna')
@section('content')
<div class="heading"><h1>Pengguna</h1><form class="row"><input aria-label="Cari nama, username atau email" name="q" placeholder="Nama, username atau email" value="{{ $q }}"><button class="btn">Cari</button></form></div>
<section class="card stack">
    <details @if($errors->any() && old('email')) open @endif>
        <summary>Tambah pengguna</summary>
        <form class="filters" method="post" action="{{ route('admin.users.store') }}">@csrf
            <label>Nama<input name="name" maxlength="90" value="{{ old('email') ? old('name') : '' }}" required></label>
            <label>Email<input type="email" name="email" value="{{ old('email') }}" required></label>
            <label>Username<input name="username" minlength="3" maxlength="40" pattern="[A-Za-z0-9_.\-]+" value="{{ old('email') ? old('username') : '' }}" placeholder="Otomatis dari email jika kosong"></label>
            <label>Peran<select name="role">@foreach(array_reverse(\App\Models\User::ROLES,true) as $key=>$label)<option value="{{ $key }}" @selected(old('role')===$key)>{{ $label }}</option>@endforeach</select></label>
            <label>Kata sandi<input type="password" minlength="8" maxlength="72" name="password" placeholder="Minimal 8 karakter" autocomplete="new-password" required></label>
            <button class="btn primary">Buat akun</button>
        </form>
    </details>
    @forelse($users as $user)
        @if($user->is(auth()->user()))
            <div><a class="text-link" href="{{ route('profile') }}">{{ $user->name }} · Profil saya</a><small>{{ $user->username }} · {{ $user->email }} · {{ $user->roleName() }}</small></div>
        @else
            <details>
                <summary>{{ $user->name }} · {{ $user->roleName() }} {{ $user->active?'':'· Nonaktif' }}<small>{{ $user->username }} · {{ $user->email }}</small></summary>
                <form class="filters" method="post" action="{{ route('admin.users.update',$user) }}">@csrf @method('PUT')
                    <label>Nama<input name="name" maxlength="90" required value="{{ $user->name }}"></label>
                    <label>Username<input name="username" required minlength="3" maxlength="40" pattern="[A-Za-z0-9_.\-]+" value="{{ $user->username }}"></label>
                    <label>Peran<select name="role">@foreach(\App\Models\User::ROLES as $key=>$label)<option value="{{ $key }}" @selected($user->role===$key)>{{ $label }}</option>@endforeach</select></label>
                    <label>Status<select name="active"><option value="1" @selected($user->active)>Aktif</option><option value="0" @selected(!$user->active)>Nonaktif</option></select></label>
                    <label>Sandi baru (opsional)<input name="password" type="password" minlength="8" maxlength="72" autocomplete="new-password"></label>
                    <button class="btn primary">Simpan</button>
                </form>
                <form method="post" action="{{ route('admin.users.delete',$user) }}" data-confirm="Arsipkan akun {{ $user->email }}? Akun tidak lagi dapat masuk. Email dan username dapat digunakan untuk akun baru. Riwayat tiket tetap ada. Penugasan petugas yang masih berjalan dilepas.">
                    @csrf @method('DELETE')
                    <button class="btn danger-text">Arsipkan pengguna</button>
                    <small>Akun disembunyikan dari daftar; email dan username dapat digunakan lagi.</small>
                </form>
            </details>
        @endif
    @empty<p>Tidak ada pengguna yang cocok.</p>@endforelse
    @include('partials.pager',['pages'=>$users])
</section>
@endsection

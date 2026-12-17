@extends('layouts.app')
@section('title','Pengguna')
@section('content')
<div class="heading"><h1>Pengguna</h1><form class="row"><input type="hidden" name="tab" value="{{ $tab }}"><input aria-label="Cari nama, username atau email" name="q" placeholder="Nama, username atau email" value="{{ $q }}"><button class="btn">Cari</button></form></div>
<div class="row">
    <a class="btn {{ $tab === 'daftar' ? 'primary' : '' }}" href="{{ route('admin.users', ['tab'=>'daftar']) }}">Daftar pengguna</a>
    <a class="btn {{ $tab === 'arsip' ? 'primary' : '' }}" href="{{ route('admin.users', ['tab'=>'arsip']) }}">Arsip pengguna</a>
</div>
<section class="card stack">
@if($tab === 'arsip')
    @forelse($users as $user)
        <details @if((string) old('restore_user_id') === (string) $user->id && $errors->any()) open @endif>
            <summary>{{ $user->name }} · {{ $user->roleName() }} · Diarsipkan
                <small>Username: {{ $user->archived_username }} · {{ $user->archived_email }} · {{ $user->archived_at->format('d/m/Y H:i') }}</small>
            </summary>
            <form class="filters" method="post" action="{{ route('admin.users.restore', $user) }}" data-confirm="Pulihkan akun ini dan aktifkan akses login kembali?" data-confirm-title="Pulihkan pengguna" data-confirm-label="Ya, pulihkan akun" data-confirm-tone="primary">
                @csrf @method('PATCH')
                <input type="hidden" name="restore_user_id" value="{{ $user->id }}">
                <label>Email<input name="email" type="email" maxlength="180" value="{{ (string) old('restore_user_id') === (string) $user->id ? old('email') : $user->archived_email }}" required></label>
                <label>Username<input name="username" minlength="1" maxlength="40" pattern="[A-Za-z0-9_.\-]+" value="{{ (string) old('restore_user_id') === (string) $user->id ? old('username') : $user->archived_username }}" required></label>
                <label>Kata sandi baru<input name="password" type="password" minlength="8" maxlength="72" autocomplete="new-password" required></label>
                <label>Ulangi kata sandi<input name="password_confirmation" type="password" minlength="8" maxlength="72" autocomplete="new-password" required></label>
                <small>Jika email atau username telah digunakan akun baru, pilih penggantinya. Riwayat tiket lama tetap pada akun ini.</small>
                <button class="btn primary">Pulihkan pengguna</button>
            </form>
        </details>
    @empty<p>Belum ada akun yang diarsipkan.</p>@endforelse
@else
    <details @if($errors->any() && old('email')) open @endif>
        <summary>Tambah pengguna</summary>
        <form class="filters" method="post" action="{{ route('admin.users.store') }}">@csrf
            <label>Nama<input name="name" maxlength="90" value="{{ old('email') ? old('name') : '' }}" required></label>
            <label>Email<input type="email" name="email" value="{{ old('email') }}" required></label>
            <label>Username<input name="username" minlength="1" maxlength="40" pattern="[A-Za-z0-9_.\-]+" value="{{ old('email') ? old('username') : '' }}" placeholder="Otomatis dari nama depan jika kosong"></label>
            <label>Peran<select name="role">@foreach(array_reverse(auth()->user()->managedRoles(),true) as $key=>$label)<option value="{{ $key }}" @selected(old('role')===$key)>{{ $label }}</option>@endforeach</select></label>
            <label>Kata sandi<input type="password" minlength="8" maxlength="72" name="password" placeholder="Minimal 8 karakter" autocomplete="new-password" required></label>
            <button class="btn primary">Buat akun</button>
        </form>
    </details>
    @forelse($users as $user)
        @if($user->is(auth()->user()))
            <div><a class="text-link" href="{{ route('profile') }}">{{ $user->name }} · Profil saya</a><small>Username: {{ $user->username }} · {{ $user->email }} · {{ $user->roleName() }}</small></div>
        @elseif(auth()->user()->canManageUser($user))
            <details>
                <summary>{{ $user->name }} · {{ $user->roleName() }} {{ $user->active?'':'· Nonaktif' }}<small>Username: {{ $user->username }} · {{ $user->email }}</small></summary>
                <form class="filters" method="post" action="{{ route('admin.users.update',$user) }}">@csrf @method('PUT')
                    <label>Nama<input name="name" maxlength="90" required value="{{ $user->name }}"></label>
                    <label>Username<input name="username" required minlength="1" maxlength="40" pattern="[A-Za-z0-9_.\-]+" value="{{ $user->username }}"></label>
                    <label>Peran<select name="role">@foreach(auth()->user()->managedRoles() as $key=>$label)<option value="{{ $key }}" @selected($user->role===$key)>{{ $label }}</option>@endforeach</select></label>
                    <label>Status<select name="active"><option value="1" @selected($user->active)>Aktif</option><option value="0" @selected(!$user->active)>Nonaktif</option></select></label>
                    <label>Sandi baru (opsional)<input name="password" type="password" minlength="8" maxlength="72" autocomplete="new-password"></label>
                    <button class="btn primary">Simpan</button>
                </form>
                <form method="post" action="{{ route('admin.users.delete',$user) }}" data-confirm="Arsipkan akun {{ $user->email }}? Akun tidak lagi dapat masuk. Email dan username dapat digunakan untuk akun baru. Riwayat tiket tetap ada. Penugasan petugas yang masih berjalan dilepas." data-confirm-title="Arsipkan pengguna" data-confirm-label="Ya, arsipkan akun">
                    @csrf @method('DELETE')
                    <button class="btn danger-text">Arsipkan pengguna</button>
                    <small>Akun disembunyikan dari daftar; email dan username dapat digunakan lagi.</small>
                </form>
            </details>
        @endif
    @empty<p>Tidak ada pengguna yang cocok.</p>@endforelse
    @endif
    @include('partials.pager',['pages'=>$users])
</section>
@endsection

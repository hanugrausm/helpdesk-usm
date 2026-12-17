@extends('layouts.app')
@section('title','Kategori')
@section('content')
<div class="heading"><h1>Kategori tiket</h1></div>
<section class="card stack narrow">
    <form action="{{ route('admin.categories.store') }}" method="post" class="row">@csrf<input aria-label="Kategori baru" required name="name" placeholder="Nama kategori baru" minlength="3" maxlength="70"><button class="btn primary">Tambah</button></form>
    @foreach($categories as $category)
        <details><summary>{{ $category->name }} · {{ $category->tickets_count }} tiket</summary>
            <div class="row">
                <form class="row grow" method="post" action="{{ route('admin.categories.update',$category) }}">@csrf @method('PUT')
                <input aria-label="Ubah nama kategori" required name="name" value="{{ $category->name }}" minlength="3" maxlength="70"><button class="btn">Simpan</button></form>
                @if(!$category->tickets_count && $categories->count()>1)
                <form method="post" action="{{ route('admin.categories.delete',$category) }}" data-confirm="Hapus kategori ini dari daftar? Kategori yang memiliki riwayat tiket tidak dapat dihapus." data-confirm-title="Hapus kategori" data-confirm-label="Ya, hapus kategori">@csrf @method('DELETE')<button class="btn danger-text">Hapus</button></form>
                @endif
            </div>
        </details>
    @endforeach
</section>
@endsection

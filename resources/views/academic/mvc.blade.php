@extends('layouts.app')
@section('title','Demo MVC')
@section('content')
<div class="heading"><div><h1>Demo MVC</h1><p>Laravel · Model, View, Controller</p></div><a href="{{ route('academic.index') }}" class="btn">Kembali ke portal</a></div>
<div class="flash info">Tiket latihan diolah dengan Eloquent pada SQLite in-memory terpisah dan snapshot sesi, bukan tabel tiket produksi. Data yang dibuat juga muncul di demo MVP dan MVVM.</div>
<section class="card stack">
    <h2>Daftar tiket latihan</h2>
    @foreach($rows as $ticket)
    <details id="demo-{{ $ticket['id'] }}">
        <summary>{{ $ticket['number'] }} · {{ $ticket['title'] }} <small>{{ $ticket['category'] }} · {{ $ticket['priority_label'] }} · {{ $ticket['status_label'] }}</small></summary>
        <p>{{ $ticket['description'] }}</p>
    </details>
    @endforeach
</section>
<form class="card stack narrow" method="post" action="{{ route('academic.mvc.store') }}">
    @csrf
    <h2>Buat tiket latihan</h2>
    <label>Judul<input name="title" required minlength="5" maxlength="120" value="{{ old('title') }}"></label>
    <label>Kategori<select name="category_id" required>@foreach($categories as $cat)<option value="{{ $cat->id }}" @selected(old('category_id')==$cat->id)>{{ $cat->name }}</option>@endforeach</select></label>
    <label>Prioritas<select name="priority">@foreach(\App\Models\Ticket::PRIORITIES as $key=>$label)<option value="{{ $key }}" @selected(old('priority','medium')===$key)>{{ $label }}</option>@endforeach</select></label>
    <label>Deskripsi<textarea name="description" required minlength="10" maxlength="2000" rows="4">{{ old('description') }}</textarea></label>
    <button class="btn primary">Kirim tiket latihan</button>
</form>
@endsection

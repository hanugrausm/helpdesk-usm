@extends('layouts.app')
@section('title','Panel MVVM')
@section('content')
@if(!empty($demo))<div class="flash info">Mode praktikum: data fiktif dalam sesi ini, tidak mengubah tiket asli. <a href="{{ route('academic.index') }}">Kembali ke portal</a></div>@endif
<div id="vue-app" v-cloak data-endpoint="{{ $endpoint ?? route('api.tickets.index') }}">
    <div class="heading"><div><h1>Panel MVVM</h1><p>Daftar tiket · Vue 3</p></div><button class="btn" v-on:click="load(meta.current_page)" :disabled="busy"><i aria-hidden="true" class="icon-refresh-cw"></i>Muat ulang</button></div>
    <div class="flash info" v-if="message" role="status">@{{ message }}</div>
    <div class="card flush">
        <form v-on:submit.prevent="load(1)" class="filters pad">
            <label>Cari tiket<input type="search" v-model.trim="q" maxlength="120" placeholder="Judul atau nomor"></label>
            <label>Status<select v-model="status"><option value="">Semua status</option>@foreach(\App\Models\Ticket::STATES as $key=>$name)<option value="{{ $key }}">{{ $name }}</option>@endforeach</select></label>
            <label>Prioritas<select v-model="priority"><option value="">Semua prioritas</option>@foreach(\App\Models\Ticket::PRIORITIES as $key=>$name)<option value="{{ $key }}">{{ $name }}</option>@endforeach</select></label>
            <button class="btn primary" :disabled="busy">Cari</button>
        </form>
        <div class="pad" role="status"><span class="prio high">Prioritas tinggi</span> <strong data-high-count>@{{ highPriorityCount }}</strong> tiket pada halaman ini</div>
        <ul class="items">
            <li v-for="t in tickets" :key="t.id">
                <div><a class="ticket-title" :href="t.url">@{{ t.title }}</a><small>@{{ t.number }} · @{{ t.category }}</small></div>
                <span class="prio" :class="t.priority">@{{ t.priority_label }}</span><span class="badge" :class="t.status">@{{ t.status_label }}</span>
            </li>
            <li class="empty" v-if="!tickets.length && !busy">Tidak ada hasil.</li>
        </ul>
        <div class="pager"><span>@{{ busy?'Memuat…':summary }}</span><div class="row">
            <button class="btn" v-on:click="load(meta.current_page-1)" :disabled="busy || meta.current_page<=1">Sebelumnya</button>
            <button class="btn" v-on:click="load(meta.current_page+1)" :disabled="busy || meta.current_page>=meta.last_page">Berikutnya</button>
        </div></div>
    </div>
    @if(!empty($demo) || auth()->user()->role==='mahasiswa')
    <form class="card stack narrow" v-on:submit.prevent="save">
        <h2>Buat tiket</h2>
        <label>Judul<input v-model="form.title" minlength="5" required maxlength="120"><small>@{{ titleLength }}/120 karakter</small></label>
        <div class="pair">
            <label>Kategori<select v-model="form.category_id" required><option value="">Pilih kategori</option>@foreach($categories as $cat)<option value="{{ $cat->id }}">{{ $cat->name }}</option>@endforeach</select></label>
            <label>Prioritas<select v-model="form.priority">@foreach(\App\Models\Ticket::PRIORITIES as $key=>$name)<option value="{{ $key }}">{{ $name }}</option>@endforeach</select></label>
        </div>
        <label>Deskripsi<textarea required v-model="form.description" minlength="10" maxlength="2000" rows="4"></textarea><small>Minimal 10 karakter · @{{ form.description.length }}/2000</small></label>
        <div class="warning flash" role="alert" v-if="error">@{{ error }}</div>
        <div><button class="btn primary" :disabled="busy || !canSave">Kirim tiket</button></div>
    </form>
    @endif
</div>
<script src="{{ asset('vendor/vue-3.5.13.global.prod.js') }}"></script>
<script src="{{ asset('js/mvvm.js') }}"></script>
@endsection

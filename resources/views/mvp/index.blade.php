@extends('layouts.app')
@section('title','Panel MVP')
@section('content')
@if(!empty($demo))<div class="flash info">Mode praktikum: data fiktif dalam sesi ini, tidak mengubah tiket asli. <a href="{{ route('academic.index') }}">Kembali ke portal</a></div>@endif
<div id="mvp" data-endpoint="{{ $endpoint ?? route('api.tickets.index') }}">
    <div class="heading"><div><h1>Panel MVP</h1><p>Daftar tiket · Backbone.js</p></div><button class="btn reload"><i aria-hidden="true" class="icon-refresh-cw"></i>Muat ulang</button></div>
    <div class="card flush">
        <form class="filters pad">
            <label>Cari tiket<input type="search" name="q" placeholder="Judul atau nomor" maxlength="120"></label>
            <label>Status<select name="status"><option value="">Semua status</option>@foreach(\App\Models\Ticket::STATES as $key=>$name)<option value="{{ $key }}">{{ $name }}</option>@endforeach</select></label>
            <label>Prioritas<select name="priority"><option value="">Semua prioritas</option>@foreach(\App\Models\Ticket::PRIORITIES as $key=>$name)<option value="{{ $key }}">{{ $name }}</option>@endforeach</select></label>
            <button class="btn primary">Cari</button>
        </form>
        <ul class="items"></ul>
        <div class="pager"><span class="message" role="status"></span><div class="row"><button class="btn prev" disabled>Sebelumnya</button><button class="btn next" disabled>Berikutnya</button></div></div>
    </div>
</div>
@foreach(['jquery-3.7.1.min','underscore-1.13.7.min','backbone-1.6.0.min'] as $script)<script src="{{ asset('vendor/'.$script.'.js') }}"></script>@endforeach
<script type="module" src="{{ asset('js/mvp.js') }}"></script>
@endsection

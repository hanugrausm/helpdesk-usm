@extends('layouts.app')
@section('title','Daftar tiket')
@section('content')
<div class="heading">
    <div><h1>{{ ['owner'=>'Semua tiket','admin'=>'Semua tiket','mahasiswa'=>'Tiket saya','petugas'=>'Tugas saya'][auth()->user()->role] }}</h1><p>{{ $tickets->total() }} tiket sesuai pilihan</p></div>
    @if(auth()->user()->role==='mahasiswa')<a class="btn primary" href="{{ route('tickets.create') }}"><i aria-hidden="true" class="icon-plus"></i>Buat tiket</a>@endif
</div>
<section class="card flush">
    <form class="filters pad" method="get">
        <label>Cari tiket<input type="search" name="q" value="{{ request('q') }}" maxlength="120" placeholder="Judul atau nomor"></label>
        <label>Kategori<select name="category_id"><option value="">Semua kategori</option>@foreach($categories as $cat)<option value="{{ $cat->id }}" @selected(request('category_id')==$cat->id)>{{ $cat->name }}</option>@endforeach</select></label>
        <label>Status<select name="status"><option value="">Semua status</option>@foreach(\App\Models\Ticket::STATES as $key=>$label)<option value="{{ $key }}" @selected(request('status')===$key)>{{ $label }}</option>@endforeach</select></label>
        <label>Prioritas<select name="priority"><option value="">Semua</option>@foreach(\App\Models\Ticket::PRIORITIES as $key=>$label)<option value="{{ $key }}" @selected(request('priority')===$key)>{{ $label }}</option>@endforeach</select></label>
        <label>Antrean<select name="scope"><option value="">Semua tiket</option>@foreach(['late'=>'Lewat tenggat','active'=>'Aktif','unassigned'=>'Tanpa petugas'] as $key=>$label)<option value="{{ $key }}" @selected(request('scope')===$key)>{{ $label }}</option>@endforeach</select></label>
        <button class="btn primary"><i aria-hidden="true" class="icon-search"></i>Cari</button>
        @if(request()->hasAny(['q','category_id','status','priority','scope']))<a class="btn" href="{{ route('tickets.index') }}">Reset</a>@endif
    </form>
    @if($counts->count())
    <div class="status-strip">@foreach(\App\Models\Ticket::STATES as $key=>$label)
        @if(isset($counts[$key]))<a class="badge {{ $key }}" href="{{ route('tickets.index',array_merge(request()->except('page'),['status'=>$key])) }}">{{ $label }} · {{ $counts[$key] }}</a>@endif
    @endforeach</div>
    @endif
    @include('tickets.table',['rows'=>$tickets])
    @include('partials.pager',['pages'=>$tickets])
</section>
@endsection

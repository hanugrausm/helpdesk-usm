@extends('layouts.app')
@section('title',$title)
@section('content')
<div class="heading"><div><h1>{{ $title }}</h1><p>Dokumentasi akademik Helpdesk USM</p></div><a class="btn" href="{{ route('academic.index') }}">Kembali ke portal</a></div>
@if($page==='arsitektur')
<section class="card stack">
    <h2>Alur arsitektur</h2>
    @foreach([['MVC','Request','Route + Middleware','Controller','Eloquent','Blade / Response'],['MVP','Interaksi View','Presenter','Repository / API','Model','View.renderItems'],['MVVM','View (v-model)','ViewModel Vue','API Laravel','Reactive state','Computed / View']] as $flow)
    @php $label=array_shift($flow); $steps=$flow; @endphp
    <div><strong>{{ $label }}</strong><div class="academic-flow">@foreach($steps as $step)<span>{{ $step }}</span>@unless($loop->last)<b aria-hidden="true">→</b>@endunless @endforeach</div></div>
    @endforeach
    <h2>Relasi utama database</h2>
    <div class="academic-flow"><span>users (pelapor)</span><b>1 → N</b><span>tickets</span><b>N → 1</b><span>categories</span></div>
    <div class="academic-flow"><span>users (petugas)</span><b>1 → N</b><span>tickets</span><b>1 → N</b><span>ticket_events</span></div>
    <div class="academic-flow"><span>users</span><b>1 → N</b><span>alerts / access_logs</span></div>
    <p><small>Relasi dan atribut lengkap tersedia pada dokumen di bawah.</small></p>
</section>
@endif
<section class="card academic-document">{!! $html !!}</section>
@endsection

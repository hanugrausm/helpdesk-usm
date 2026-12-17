@extends('layouts.app')
@section('title','Beranda')
@section('content')
@php
    $role = auth()->user()->role;
    $cards = [
        ['Total tiket',$total,[],'tickets','blue'],
        ['Sedang diproses',$counts['in_progress']??0,['status'=>'in_progress'],'loader-circle','amber'],
        ['Lewat tenggat',$late,['scope'=>'late'],'alarm-clock','red'],
        ['Ditutup',$counts['closed']??0,['status'=>'closed'],'circle-check-big','green'],
    ];
    $peak=max(1,$created->max(),$resolved->max());
    $top=max(4,ceil($peak/4)*4);
    $next = match($role) {
        'owner','admin'=>['Perlu penugasan','unassigned','user-round-plus'],
        'petugas'=>['Perlu ditangani','active','play'],
        default=>['Perlu konfirmasi','resolved','message-square-check'],
    };
@endphp
<div class="heading">
    <div><h1>{{ ['owner'=>'Ringkasan layanan','admin'=>'Ringkasan layanan','petugas'=>'Ringkasan tugas','mahasiswa'=>'Beranda saya'][$role] }}</h1>
        <p>{{ now()->translatedFormat('l, j F Y') }} <span class="dot">·</span> {{ auth()->user()->managesTickets()?'Seluruh layanan TI':($role==='petugas'?'Tiket yang ditugaskan kepada Anda':'Tiket yang Anda laporkan') }}</p>
    </div>
    @if($role==='mahasiswa')<a class="btn primary" href="{{ route('tickets.create') }}"><i aria-hidden="true" class="icon-plus"></i>Buat tiket</a>
    @else<a class="btn primary" href="{{ route('tickets.index',$filters) }}"><i aria-hidden="true" class="icon-{{ $next[2] }}"></i>{{ $next[0] }} <b class="count">{{ $queue }}</b></a>@endif
</div>
@if($role==='mahasiswa' && $queue)
<a class="flash info spread" href="{{ route('tickets.index',$filters) }}"><span>{{ $queue }} tiket menunggu konfirmasi Anda.</span><b>Tinjau solusi →</b></a>
@endif
<section class="stats">
    @foreach($cards as [$label,$value,$params,$icon,$tone])
    <a href="{{ route('tickets.index',$params) }}" class="card metric">
        <div><span>{{ $label }}</span><b>{{ $value }}</b></div>
        <i aria-hidden="true" class="icon-{{ $icon }} tile {{ $tone }}"></i>
    </a>
    @endforeach
</section>
<div class="charts">
    <section class="card graph">
        <div class="spread"><h2>Aktivitas tiket</h2><span class="period"><i aria-hidden="true" class="icon-calendar-days"></i>7 hari terakhir</span></div>
        <div class="legend"><span>Masuk</span><span>Solusi diberikan</span></div>
        <div class="plot">
            @foreach(range(0,4) as $n)
                <div class="gridline" style="bottom:{{ $n*25 }}%"><small>{{ $top*$n/4 }}</small></div>
            @endforeach
            @foreach($days as $day)
                @php
                    $a=$created[$day->toDateString()]??0;
                    $b=$resolved[$day->toDateString()]??0;
                @endphp
                <div tabindex="0" class="bars" aria-label="{{ $day->translatedFormat('j M') }}, {{ $a }} masuk, {{ $b }} solusi">
                    <span style="height:{{ $a*100/$top }}%"></span><span style="height:{{ $b*100/$top }}%"></span>
                    <small>{{ $day->translatedFormat('D') }}</small><div>{{ $a }} masuk · {{ $b }} solusi</div>
                </div>
            @endforeach
        </div>
    </section>
    <section class="card distribution">
        <div class="spread"><h2>Kategori tiket</h2><a href="{{ route('tickets.index') }}" aria-label="Lihat tiket" class="text-link"><i aria-hidden="true" class="icon-arrow-up-right"></i></a></div>
        <div class="category-list">
            @forelse($categoryStats as $stat)
                <a href="{{ route('tickets.index',['category_id'=>$stat->category_id]) }}">
                    <div class="spread"><span>{{ $stat->category->name }}</span><b>{{ $stat->n }}</b></div>
                    <div class="rail"><div style="width:{{ 100*$stat->n/max($total,1) }}%"></div></div>
                </a>
            @empty<p>Belum ada tiket.</p>@endforelse
        </div>
    </section>
</div>
<section class="card flush">
    <div class="spread pad"><h2>Aktivitas terbaru</h2><a class="text-link" href="{{ route('tickets.index') }}">Semua tiket <i aria-hidden="true" class="icon-arrow-right"></i></a></div>
    @include('tickets.table',['rows'=>$latest])
</section>
@endsection

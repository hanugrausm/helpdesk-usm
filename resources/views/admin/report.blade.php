@extends('layouts.app')
@section('title','Laporan')
@section('content')
<div class="heading">
    <div><h1>Laporan layanan TI</h1><p>Tiket yang dibuat pada {{ $from }} hingga {{ $to }} (WIB)</p></div>
    <div class="row no-print"><button class="btn" onclick="window.print()"><i aria-hidden="true" class="icon-printer"></i>Cetak / PDF</button><a class="btn primary" href="{{ route('admin.csv',compact('from','to')) }}"><i aria-hidden="true" class="icon-download"></i>Unduh CSV</a></div>
</div>
<section class="card flush">
    <form class="filters pad no-print">
        <label>Mulai<input type="date" name="from" value="{{ $from }}" required></label>
        <label>Sampai<input type="date" name="to" value="{{ $to }}" required></label>
        <button class="btn">Terapkan</button>
    </form>
    <div class="report-summary pad">
        <div><small>Total tiket</small><h2>{{ $tickets->count() }}</h2></div>
        <div><small>Ditutup</small><h2>{{ $tickets->where('status','closed')->count() }}</h2></div>
        <div><small>Solusi tepat waktu</small><h2>{{ $met }} / {{ $resolved->count() }}</h2></div>
        <div><small>Rata-rata penilaian</small><h2>{{ $tickets->avg('rating') ? number_format($tickets->avg('rating'),1,',','.').' / 5' : '—' }}</h2></div>
    </div>
    @include('tickets.table',['rows'=>$tickets])
</section>
@endsection

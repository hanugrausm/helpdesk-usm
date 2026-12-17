@extends('layouts.app')
@section('title','Notifikasi')
@section('content')
<div class="heading"><h1>Notifikasi</h1>
    <form method="post" action="{{ route('alerts.read') }}">@csrf<button class="btn"><i aria-hidden="true" class="icon-check-check"></i>Tandai semua dibaca</button></form>
</div>
<section class="card flush">
@forelse($alerts as $alert)
    <div class="notice pad {{ !$alert->read_at?'unread':'' }}">
        <i aria-hidden="true" class="icon-bell tile blue"></i><div>
        @if($alert->ticket && auth()->user()->can('view',$alert->ticket))
            <a class="ticket-title" href="{{ route('tickets.show',$alert->ticket) }}">{{ $alert->message }}</a>
            <small>{{ $alert->ticket->title }}</small>
        @else <b>{{ $alert->message }}</b><small>Tiket tidak tersedia.</small>@endif
        </div><small>{{ $alert->created_at->translatedFormat('j M, H.i') }}</small>
    </div>
@empty<p class="empty">Belum ada notifikasi.</p>@endforelse
@include('partials.pager',['pages'=>$alerts])
</section>
@endsection

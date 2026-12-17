@extends('layouts.app')
@section('title',$ticket->number())
@section('content')
<div class="heading">
    <div><a class="text-link" href="{{ route('tickets.index') }}"><i aria-hidden="true" class="icon-arrow-left"></i>Daftar tiket</a><h1>{{ $ticket->title }}</h1></div>
    <span class="badge {{ $ticket->status }}">{{ \App\Models\Ticket::STATES[$ticket->status] }}</span>
</div>
<div class="split details">
    <div class="stack">
        <section class="card stack">
            <h2>Laporan</h2><div class="prose">{{ $ticket->description }}</div>
            @if($ticket->attachment)<a class="text-link" href="{{ route('tickets.attachment',$ticket) }}"><i aria-hidden="true" class="icon-paperclip"></i>Unduh lampiran</a>@endif
            @can('update',$ticket)
            <div class="row"><a class="btn" href="{{ route('tickets.edit',$ticket) }}"><i aria-hidden="true" class="icon-pencil"></i>Ubah</a>
                <form method="post" action="{{ route('tickets.destroy',$ticket) }}" data-confirm="Tarik laporan ini dari antrean? Laporan tidak lagi muncul di daftar tiket aktif." data-confirm-title="Tarik laporan" data-confirm-label="Ya, tarik laporan">@csrf @method('DELETE')<button class="btn danger-text">Tarik laporan</button></form>
            </div>
            @endcan
        </section>
        @include('tickets.actions')
        <section class="card stack">
            <h2>Riwayat & diskusi</h2>
            <ol class="timeline">
            @forelse($ticket->events as $event)
                <li><b>{{ $event->label }}</b><small>{{ $event->user->displayName() }} · {{ $event->created_at->translatedFormat('j M Y, H.i') }} WIB</small>
                    @if($event->message)<div class="prose">{{ $event->message }}</div>@endif
                </li>
            @empty<li>Belum ada riwayat untuk tiket ini.</li>@endforelse
            </ol>
            @can('comment',$ticket)
            <form class="stack" method="post" action="{{ route('tickets.comment',$ticket) }}">@csrf
                <label>Tambahkan komentar<textarea name="comment" rows="3" required maxlength="2000" placeholder="Tulis tanggapan atau informasi tambahan">{{ old('comment') }}</textarea></label>
                <div><button class="btn"><i aria-hidden="true" class="icon-send"></i>Kirim komentar</button></div>
            </form>
            @endcan
        </section>
    </div>
    <aside class="card stack"><h2>Detail tiket</h2>
        <dl>
            <dt>Nomor</dt><dd>{{ $ticket->number() }}</dd>
            <dt>Pelapor</dt><dd>{{ $ticket->user->displayName() }}</dd>
            <dt>Petugas</dt><dd>{{ $ticket->assignee?->displayName() ?? 'Belum ditugaskan' }}</dd>
            <dt>Kategori</dt><dd>{{ $ticket->category->name }}</dd>
            <dt>Lokasi</dt><dd>{{ $ticket->location ?: 'Tidak dicantumkan' }}</dd>
            <dt>Prioritas</dt><dd><span class="prio {{ $ticket->priority }}">{{ \App\Models\Ticket::PRIORITIES[$ticket->priority] }}</span></dd>
            <dt>Dibuat</dt><dd>{{ $ticket->created_at->translatedFormat('j M Y, H.i') }} WIB</dd>
            <dt>Tenggat</dt><dd @class(['danger-text'=>$ticket->late()])>{{ $ticket->due_at?->translatedFormat('j M Y, H.i') ?? '—' }} WIB {{ $ticket->late()?'· Terlewat':'' }}</dd>
            @if($ticket->resolved_at)<dt>Solusi</dt><dd>{{ $ticket->resolved_at->translatedFormat('j M Y, H.i') }} WIB</dd>@endif
            @if($ticket->rating)<dt>Penilaian</dt><dd>{{ $ticket->rating }} / 5</dd>@endif
        </dl>
    </aside>
</div>
@endsection

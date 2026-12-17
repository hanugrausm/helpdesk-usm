@can('assign',$ticket)
<form method="post" action="{{ route('admin.assign',$ticket) }}" class="card stack">@csrf @method('PATCH')
    <h2>Penugasan</h2>
    <label>Petugas TI<select name="assignee_id" required><option value="">Pilih petugas</option>
        @foreach($agents as $agent)<option value="{{ $agent->id }}" @disabled($agent->id===$ticket->assignee_id)>{{ $agent->name }}</option>@endforeach
    </select></label>
    <div><button class="btn primary">{{ $ticket->assignee_id?'Alihkan tugas':'Tugaskan' }}</button></div>
</form>
@endcan
@can('handle',$ticket)
<form method="post" action="{{ route('tickets.handle',$ticket) }}" class="card stack">@csrf @method('PATCH')
    <h2>Penanganan</h2>
    @if($ticket->status==='in_progress')
        <label>Solusi<textarea name="solution" minlength="10" maxlength="2000" rows="4" placeholder="Jelaskan tindakan perbaikan dan cara memeriksa hasilnya." required>{{ old('solution') }}</textarea></label>
        <div><button class="btn primary" name="action" value="resolve">Kirim solusi</button></div>
    @else
        <div><button class="btn primary" name="action" value="start">Mulai penanganan</button></div>
    @endif
</form>
@endcan
@can('confirm',$ticket)
<section class="card stack">
    <h2>{{ auth()->user()->managesTickets() ? 'Konfirmasi penyelesaian (pelapor diarsipkan)' : 'Apakah kendala sudah teratasi?' }}</h2>
    @if($solution=$ticket->events->where('label','Solusi diberikan')->last())<div class="prose flash info">{{ $solution->message }}</div>@endif
    <form class="stack" action="{{ route('tickets.confirm',$ticket) }}" method="post">@csrf
        @if(auth()->user()->role==='mahasiswa')<label>Nilai pelayanan (opsional)<select name="rating"><option value="">Tanpa penilaian</option>@foreach(range(5,1) as $i)<option value="{{ $i }}">{{ $i }} / 5</option>@endforeach</select></label>@endif
        <div><button class="btn primary" name="action" value="close">Ya, tutup tiket</button></div>
    </form>
    <details @if(old('action')==='reopen') open @endif><summary>Masih bermasalah</summary>
        <form class="stack" method="post" action="{{ route('tickets.confirm',$ticket) }}">@csrf
            <label>Alasan dibuka kembali<textarea name="reason" required minlength="5" maxlength="1500">{{ old('reason') }}</textarea></label>
            <button class="btn" name="action" value="reopen">Buka kembali</button>
        </form>
    </details>
</section>
@endcan

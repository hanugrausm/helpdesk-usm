<div class="scroll"><table class="ticket-table">
<thead><tr><th>Tiket</th><th>Kategori</th><th>Prioritas</th><th>Status</th><th>Petugas</th><th>Diperbarui</th></tr></thead>
<tbody>
@forelse($rows as $ticket)
<tr>
    <td data-label="Tiket"><a class="ticket-title" href="{{ route('tickets.show',$ticket) }}">{{ $ticket->title }}</a>
        <small>{{ $ticket->number() }} @if(auth()->user()->role!=='mahasiswa') · {{ $ticket->user->displayName() }} @endif</small></td>
    <td data-label="Kategori">{{ $ticket->category->name }}</td>
    <td data-label="Prioritas"><span class="prio {{ $ticket->priority }}">{{ \App\Models\Ticket::PRIORITIES[$ticket->priority] }}</span></td>
    <td data-label="Status"><span class="badge {{ $ticket->status }}">{{ \App\Models\Ticket::STATES[$ticket->status] }}</span>
        @if($ticket->late())<small class="danger-text">Lewat tenggat</small>@endif</td>
    <td data-label="Petugas">{{ $ticket->assignee?->displayName() ?? 'Belum ditugaskan' }}</td>
    <td data-label="Diperbarui" class="nowrap">{{ $ticket->updated_at->translatedFormat('d M, H.i') }}</td>
</tr>
@empty<tr><td class="empty" colspan="6">Tidak ada tiket untuk ditampilkan.</td></tr>@endforelse
</tbody></table></div>

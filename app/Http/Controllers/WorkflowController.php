<?php

namespace App\Http\Controllers;

use App\Models\Alert;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class WorkflowController extends Controller
{
    public function __construct(private TicketService $service) {}

    // Periksa kembali izin dan status saat menulis, termasuk ketika dua tab terbuka.
    private function change(Request $request, Ticket $ticket, string $ability, callable $action)
    {
        DB::transaction(function () use ($request, $ticket, $ability, $action) {
            $current = Ticket::lockForUpdate()->findOrFail($ticket->id);
            Gate::authorize($ability, $current);
            [$label,$message] = $action($current);
            $current->save();
            $this->service->record($current, $request->user(), $label, $message);
        });

        return to_route('tickets.show', $ticket)->with('success', 'Aktivitas tiket berhasil disimpan.');
    }

    public function assign(Request $request, Ticket $ticket)
    {
        return $this->change($request, $ticket, 'assign', function ($current) use ($request) {
            $data = $request->validate(['assignee_id' => ['required', 'integer']]);
            $agent = User::where('role', 'petugas')->where('active', true)->find($data['assignee_id']);
            if (! $agent || $current->assignee_id === $agent->id) {
                throw ValidationException::withMessages(['assignee_id' => 'Pilih petugas aktif yang berbeda.']);
            }
            if ($current->assignee_id) {
                Alert::where('ticket_id', $current->id)->where('user_id', $current->assignee_id)->delete();
            }
            $current->assignee_id = $agent->id;
            $current->status = 'assigned';

            return ['Petugas ditugaskan', $agent->name];
        });
    }

    public function handle(Request $request, Ticket $ticket)
    {
        return $this->change($request, $ticket, 'handle', function ($current) use ($request) {
            $data = $request->validate(['action' => 'required|in:start,resolve', 'solution' => 'nullable|required_if:action,resolve|string|min:10|max:2000']);
            if ($data['action'] === 'start' && in_array($current->status, ['assigned', 'reopened'], true)) {
                $current->status = 'in_progress';

                return ['Penanganan dimulai', null];
            }
            if ($data['action'] === 'resolve' && $current->status === 'in_progress') {
                $current->status = 'resolved';
                $current->resolved_at = now();

                return ['Solusi diberikan', $data['solution']];
            }
            throw ValidationException::withMessages(['action' => 'Tahap tidak sesuai. Muat ulang tiket.']);
        });
    }

    public function confirm(Request $request, Ticket $ticket)
    {
        return $this->change($request, $ticket, 'confirm', function ($current) use ($request) {
            $data = $request->validate([
                'action' => 'required|in:close,reopen', 'rating' => 'nullable|integer|between:1,5',
                'reason' => 'nullable|required_if:action,reopen|string|min:5|max:1500',
            ]);
            if ($data['action'] === 'close') {
                $current->status = 'closed';
                $current->rating = $request->user()->managesTickets() ? null : ($data['rating'] ?? null);

                return [$request->user()->managesTickets() ? 'Tiket ditutup oleh Admin (pelapor diarsipkan)' : 'Tiket ditutup', $current->rating ? "Penilaian layanan {$current->rating}/5" : null];
            }
            $current->status = 'reopened';
            $current->due_at = now()->addHours(Ticket::slaHours($current->priority));
            $current->resolved_at = null;

            return ['Tiket dibuka kembali', $data['reason']];
        });
    }

    public function comment(Request $request, Ticket $ticket)
    {
        return $this->change($request, $ticket, 'comment', function () use ($request) {
            $data = $request->validate(['comment' => 'required|string|max:2000']);

            return ['Komentar', $data['comment']];
        });
    }
}

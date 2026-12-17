<?php

namespace App\Services;

use App\Models\Alert;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Throwable;

class TicketService
{
    public function save(User $actor, array $data, ?Ticket $current = null): Ticket
    {
        $path = null;
        $oldPath = null;
        if ($file = $data['attachment'] ?? null) {
            $path = $file->store('bukti', 'local');
            abort_unless($path, 500, 'Berkas gagal disimpan.');
        }
        try {
            $ticket = DB::transaction(function () use ($actor, $current, $data, $path, &$oldPath) {
                $ticket = $current ? Ticket::lockForUpdate()->findOrFail($current->id) : $actor->tickets()->make(['status' => 'open']);
                if ($current) {
                    Gate::authorize('update', $ticket);
                }
                $ticket->fill(Arr::only($data, ['title', 'description', 'category_id', 'location', 'priority']));
                if (! $current || $ticket->isDirty('priority') || ! $ticket->due_at) {
                    $ticket->due_at = ($ticket->created_at ?? now())->copy()->addHours(Ticket::slaHours($ticket->priority));
                }
                if ($path) {
                    $oldPath = $ticket->attachment;
                    $ticket->attachment = $path;
                }
                $ticket->save();
                $this->record($ticket, $actor, $current ? 'Laporan diperbarui' : 'Tiket dibuat');

                return $ticket;
            });
        } catch (Throwable $error) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            throw $error;
        }
        if ($oldPath) {
            Storage::disk('local')->delete($oldPath);
        }

        return $ticket;
    }

    public function record(Ticket $ticket, User $actor, string $label, ?string $message = null): void
    {
        $ticket->events()->create(['user_id' => $actor->id, 'label' => $label, 'message' => $message]);
        $ids = User::whereIn('role', ['owner', 'admin'])->where('active', true)->pluck('id')
            ->push($ticket->user_id, $ticket->assignee_id)->filter()->unique();
        $ids = User::whereIn('id', $ids)->where('active', true)->pluck('id');
        foreach ($ids as $id) {
            if ($id !== $actor->id) {
                Alert::create(['user_id' => $id, 'ticket_id' => $ticket->id, 'message' => $ticket->number().' · '.$label]);
            }
        }
    }
}

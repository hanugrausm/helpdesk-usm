<?php

namespace App\Policies;

use App\Models\Ticket;
use App\Models\User;

class TicketPolicy
{
    public function view(User $user, Ticket $ticket): bool
    {
        return match ($user->role) {
            'owner', 'admin' => true,
            'mahasiswa' => $ticket->user_id === $user->id,
            'petugas' => $ticket->assignee_id === $user->id,
            default => false,
        };
    }

    public function update(User $user, Ticket $ticket): bool
    {
        return $user->role === 'mahasiswa' && $this->view($user, $ticket) && $ticket->status === 'open';
    }

    public function delete(User $user, Ticket $ticket): bool
    {
        return $this->update($user, $ticket);
    }

    public function comment(User $user, Ticket $ticket): bool
    {
        return $this->view($user, $ticket) && $ticket->status !== 'closed';
    }

    public function assign(User $user, Ticket $ticket): bool
    {
        return $user->managesTickets() && in_array($ticket->status, Ticket::ACTIVE, true);
    }

    public function handle(User $user, Ticket $ticket): bool
    {
        return $user->role === 'petugas' && $this->view($user, $ticket)
            && in_array($ticket->status, ['assigned', 'reopened', 'in_progress'], true);
    }

    public function confirm(User $user, Ticket $ticket): bool
    {
        return $ticket->status === 'resolved' && (
            ($user->role === 'mahasiswa' && $this->view($user, $ticket))
            || ($user->managesTickets() && $ticket->user->archived_at !== null)
        );
    }
}

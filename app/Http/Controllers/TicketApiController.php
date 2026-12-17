<?php

namespace App\Http\Controllers;

use App\Http\Requests\TicketFilter;
use App\Http\Requests\TicketRequest;
use App\Models\Ticket;
use App\Services\TicketService;
use Illuminate\Support\Facades\Gate;

class TicketApiController extends Controller
{
    private function item(Ticket $ticket): array
    {
        return $ticket->only('id', 'title', 'description', 'priority', 'status', 'category_id') + [
            'number' => $ticket->number(), 'category' => $ticket->category->name,
            'status_label' => Ticket::STATES[$ticket->status],
            'priority_label' => Ticket::PRIORITIES[$ticket->priority],
            'url' => route('tickets.show', $ticket),
        ];
    }

    public function index(TicketFilter $request)
    {
        $tickets = Ticket::visibleTo($request->user())->filtered($request->validated())
            ->with('category')->latest()->orderByDesc('id')->paginate(10);

        return response()->json([
            'data' => $tickets->getCollection()->map(fn ($t) => $this->item($t))->values(),
            'meta' => ['current_page' => $tickets->currentPage(), 'last_page' => $tickets->lastPage(), 'total' => $tickets->total()],
        ]);
    }

    public function store(TicketRequest $request, TicketService $service)
    {
        $ticket = $service->save($request->user(), $request->validated());

        return response()->json(['data' => $this->item($ticket->load('category'))], 201);
    }

    public function show(Ticket $ticket)
    {
        Gate::authorize('view', $ticket);

        return response()->json(['data' => $this->item($ticket->load('category'))]);
    }
}

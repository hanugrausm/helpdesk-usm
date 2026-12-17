<?php

namespace App\Http\Controllers;

use App\Http\Requests\TicketFilter;
use App\Http\Requests\TicketRequest;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class TicketController extends Controller
{
    public function index(TicketFilter $request)
    {
        $query = Ticket::visibleTo($request->user())->filtered($request->validated());
        $counts = (clone $query)->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');
        $tickets = $query->with(['category', 'user', 'assignee'])->latest()->orderByDesc('id')->paginate(10)->withQueryString();
        $categories = Category::orderBy('name')->get();

        return view('tickets.index', compact('tickets', 'categories', 'counts'));
    }

    public function vue()
    {
        return view('mvvm.index', ['categories' => Category::orderBy('name')->get(['id', 'name'])]);
    }

    public function create()
    {
        return view('tickets.create', ['ticket' => new Ticket(['priority' => 'medium']), 'categories' => Category::orderBy('name')->get()]);
    }

    public function store(TicketRequest $request, TicketService $service)
    {
        $ticket = $service->save($request->user(), $request->validated());

        return to_route('tickets.show', $ticket)->with('success', 'Tiket berhasil dikirim.');
    }

    public function show(Request $request, Ticket $ticket)
    {
        Gate::authorize('view', $ticket);
        $ticket->load(['category', 'user', 'assignee', 'events' => fn ($q) => $q->with('user')->orderBy('id')]);
        $agents = $request->user()->can('assign', $ticket)
            ? User::where('role', 'petugas')->where('active', true)->orderBy('name')->get() : collect();

        return view('tickets.show', compact('ticket', 'agents'));
    }

    public function attachment(Ticket $ticket)
    {
        Gate::authorize('view', $ticket);
        abort_unless($ticket->attachment && Storage::disk('local')->exists($ticket->attachment), 404);

        return Storage::disk('local')->download($ticket->attachment,
            $ticket->number().'.'.pathinfo($ticket->attachment, PATHINFO_EXTENSION), ['X-Content-Type-Options' => 'nosniff']);
    }

    public function edit(Ticket $ticket)
    {
        Gate::authorize('update', $ticket);

        return view('tickets.edit', ['ticket' => $ticket, 'categories' => Category::orderBy('name')->get()]);
    }

    public function update(TicketRequest $request, Ticket $ticket, TicketService $service)
    {
        $service->save($request->user(), $request->validated(), $ticket);

        return to_route('tickets.show', $ticket)->with('success', 'Laporan diperbarui.');
    }

    public function destroy(Request $request, Ticket $ticket, TicketService $service)
    {
        DB::transaction(function () use ($request, $ticket, $service) {
            $current = Ticket::lockForUpdate()->findOrFail($ticket->id);
            Gate::authorize('delete', $current);
            $service->record($current, $request->user(), 'Laporan ditarik');
            $current->delete();
        });

        return to_route('tickets.index')->with('success','Laporan ditarik dari antrean.');
    }
}

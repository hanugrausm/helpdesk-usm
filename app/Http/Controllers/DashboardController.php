<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class DashboardController extends Controller
{
    public function home(Request $request)
    {
        return match ($request->user()->role) {
            'owner', 'admin' => to_route('admin.panel'),
            'petugas' => to_route('petugas.panel'),
            'dosen' => to_route('academic.index'),
            'mahasiswa' => $this->index($request),
        };
    }

    public function index(Request $request)
    {
        $base = Ticket::visibleTo($request->user());
        $counts = (clone $base)->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');
        $total = $counts->sum();
        $late = (clone $base)->filtered(['scope' => 'late'])->count();
        $categoryStats = (clone $base)->with('category')->selectRaw('category_id, count(*) as n')
            ->groupBy('category_id')->orderByDesc('n')->get();
        $today = today();
        $start = $today->copy()->subDays(6);
        $created = (clone $base)->where('created_at', '>=', $start)
            ->selectRaw('DATE(created_at) as day, count(*) as n')->groupBy('day')->pluck('n', 'day');
        $resolved = DB::table('ticket_events')->whereIn('ticket_id', (clone $base)->select('id'))
            ->where('label', 'Solusi diberikan')->where('created_at', '>=', $start)
            ->selectRaw('DATE(created_at) as day, count(*) as n')->groupBy('day')->pluck('n', 'day');
        $filters = match ($request->user()->role) {
            'owner', 'admin' => ['scope' => 'unassigned'],
            'petugas' => ['scope' => 'active'],
            'mahasiswa' => ['status' => 'resolved'],
        };
        $queue = (clone $base)->filtered($filters)->count();
        $days = collect(range(0, 6))->map(fn ($i) => $start->copy()->addDays($i));
        $latest = (clone $base)->with(['category', 'user', 'assignee'])->latest('updated_at')->orderByDesc('id')->limit(5)->get();

        return view('dashboard', compact('counts', 'total', 'late', 'categoryStats', 'created', 'resolved', 'days', 'latest', 'filters', 'queue'));
    }

    public function profile()
    {
        return view('profile');
    }

    public function updateProfile(Request $request)
    {
        if (is_string($request->input('username'))) {
            $request->merge(['username' => strtolower(trim($request->input('username')))]);
        }
        $data = $request->validate([
            'username' => ['sometimes', 'required', 'string', 'min:1', 'max:40', 'regex:/^[a-z0-9_.-]+$/', Rule::unique('users', 'username')->ignore($request->user())],
            'name' => 'required|string|max:90', 'program_studi' => 'nullable|string|max:100',
            'current_password' => 'nullable|required_with:password|current_password',
            'password' => 'nullable|string|min:8|max:72|confirmed',
        ]);
        $user = $request->user();
        $user->name = $data['name'];
        $user->username = $data['username'] ?? $user->username;
        if ($user->role === 'mahasiswa') {
            $user->program_studi = $data['program_studi'] ?? null;
        }
        if (! empty($data['password'])) {
            $user->password = $data['password'];
            DB::table('sessions')->where('user_id', $user->id)->where('id', '!=', $request->session()->getId())->delete();
            $request->session()->regenerate();
        }
        $user->save();

        return back()->with('success', 'Profil disimpan.');
    }

    public function alerts(Request $request)
    {
        $alerts = $request->user()->alerts()->with('ticket')->latest('id')->paginate(12);

        return view('alerts', compact('alerts'));
    }

    public function markRead(Request $request)
    {
        $request->user()->alerts()->whereNull('read_at')->update(['read_at' => now()]);

        return back()->with('success','Semua notifikasi telah dibaca.');
    }
}

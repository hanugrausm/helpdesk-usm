<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminController extends Controller
{
    public function users(Request $request)
    {
        $q = $request->validate(['q' => 'nullable|string|max:120'])['q'] ?? '';
        $users = User::when($q !== '', fn ($b) => $b->where('name', 'like', "%$q%")->orWhere('email', 'like', "%$q%"))
            ->orderBy('name')->paginate(12)->withQueryString();

        return view('admin.users', compact('users', 'q'));
    }

    public function storeUser(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:90', 'email' => 'required|email|max:180|unique:users,email',
            'role' => ['required', Rule::in(array_keys(User::ROLES))], 'password' => 'required|string|min:8|max:72',
        ]);
        $user = new User;
        $user->fill($request->only('name', 'email', 'password'));
        $user->role = $data['role'];
        $user->save();

        return to_route('admin.users')->with('success', 'Akun baru dibuat.');
    }

    public function updateUser(Request $request, User $user)
    {
        abort_if($user->is($request->user()), 403);
        $data = $request->validate([
            'name' => 'required|string|max:90', 'active' => 'required|boolean',
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
            'password' => 'nullable|string|min:8|max:72',
        ]);
        DB::transaction(function () use ($user, $data) {
            $current = User::lockForUpdate()->findOrFail($user->id);
            $changed = $data['role'] !== $current->role;
            $active = Ticket::where('status', '!=', 'closed');
            if (($changed || ! $data['active']) && $active->where(fn ($q) => $q->where('assignee_id', $current->id)->orWhere('user_id', $current->id))->exists()) {
                throw ValidationException::withMessages(['role' => 'Masih ada tiket aktif. Selesaikan atau alihkan penugasan lebih dulu.']);
            }
            if ($changed && Ticket::where('user_id', $current->id)->orWhere('assignee_id', $current->id)->exists()) {
                throw ValidationException::withMessages(['role' => 'Gunakan akun baru untuk peran lain agar riwayat tiket tetap sesuai.']);
            }
            if ($changed) {
                $current->alerts()->delete();
            }
            $current->name = $data['name'];
            $current->active = $data['active'];
            $current->role = $data['role'];
            if (! empty($data['password'])) {
                $current->password = $data['password'];
            }
            $current->save();
            if ($changed || ! $current->active || ! empty($data['password'])) {
                DB::table('sessions')->where('user_id', $current->id)->delete();
            }
        });

        return back()->with('success', 'Data pengguna disimpan.');
    }

    public function categories()
    {
        $categories = Category::withCount('tickets')->orderBy('name')->get();

        return view('admin.categories', compact('categories'));
    }

    public function storeCategory(Request $request)
    {
        Category::create($request->validate(['name' => 'required|string|min:3|max:70|unique:categories,name']));

        return back()->with('success', 'Kategori ditambahkan.');
    }

    public function updateCategory(Request $request, Category $category)
    {
        $category->update($request->validate(['name' => ['required', 'string', 'min:3', 'max:70', Rule::unique('categories')->ignore($category)]]));

        return back()->with('success', 'Kategori diperbarui.');
    }

    public function deleteCategory(Category $category)
    {
        if ($category->tickets()->withTrashed()->exists() || Category::count() <= 1) {
            return back()->with('warning', 'Kategori terakhir atau yang memiliki riwayat tiket tidak dapat dihapus.');
        }
        $category->delete();

        return back()->with('success', 'Kategori dihapus.');
    }

    private function period(Request $request)
    {
        $dates = $request->validate(['from' => 'nullable|date_format:Y-m-d', 'to' => 'nullable|date_format:Y-m-d']);
        $from = $dates['from'] ?? now()->startOfMonth()->toDateString();
        $to = $dates['to'] ?? today()->toDateString();
        if ($to < $from) {
            throw ValidationException::withMessages(['to' => 'Tanggal akhir harus sama atau sesudah tanggal awal.']);
        }
        $query = Ticket::with(['user', 'assignee', 'category'])->whereBetween('created_at', [$from.' 00:00:00', $to.' 23:59:59'])->latest()->orderByDesc('id');

        return [$from, $to, $query];
    }

    public function report(Request $request)
    {
        [$from,$to,$query] = $this->period($request);
        $tickets = $query->get();
        $resolved = $tickets->whereNotNull('resolved_at')->whereNotNull('due_at');
        $met = $resolved->filter(fn ($t) => $t->resolved_at->lte($t->due_at))->count();

        return view('admin.report', compact('from', 'to', 'tickets', 'resolved', 'met'));
    }

    public function csv(Request $request)
    {
        [$from,$to,$query] = $this->period($request);

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Nomor', 'Dibuat (WIB)', 'Judul', 'Kategori', 'Pelapor', 'Petugas', 'Prioritas', 'Status', 'Tenggat', 'Solusi diberikan', 'Nilai'], ';', '"', '');
            foreach ($query->lazy(100) as $t) {
                $fields = [$t->number(), $t->created_at, $t->title, $t->category->name, $t->user->name, $t->assignee?->name,
                    Ticket::PRIORITIES[$t->priority], Ticket::STATES[$t->status], $t->due_at, $t->resolved_at, $t->rating];
                $safe = array_map(fn ($v) => preg_match('/^\s*[=+@-]/u', (string) $v) ? "'".$v : (string) $v, $fields);
                fputcsv($out, $safe, ';', '"', '');
            }
            fclose($out);
        }, "helpdesk-$from-$to.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function logs()
    {
        $rows = DB::table('access_logs')->leftJoin('users', 'users.id', '=', 'access_logs.user_id')
            ->select('access_logs.*','users.name')->orderByDesc('access_logs.id')->paginate(20);

        return view('admin.logs',compact('rows'));
    }
}

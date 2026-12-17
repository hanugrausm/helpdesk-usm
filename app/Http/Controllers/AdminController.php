<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminController extends Controller
{
    public function users(Request $request)
    {
        $filters = $request->validate(['q' => 'nullable|string|max:120', 'tab' => 'nullable|in:daftar,arsip']);
        $q = $filters['q'] ?? '';
        $tab = $filters['tab'] ?? 'daftar';
        $archived = $tab === 'arsip';
        $users = User::query()
            ->when($request->user()->role === 'admin', fn ($query) => $query->where(fn ($q) => $q->whereIn('role', ['mahasiswa','petugas'])->orWhere('id', $request->user()->id)))
            ->when($archived, fn ($query) => $query->whereNotNull('archived_at'), fn ($query) => $query->whereNull('archived_at'))
            ->when($q !== '', fn ($query) => $query->where(fn ($search) => $search
                ->where('name', 'like', "%$q%")
                ->orWhere($archived ? 'archived_email' : 'email', 'like', "%$q%")
                ->orWhere($archived ? 'archived_username' : 'username', 'like', "%$q%")))
            ->orderBy('name')->paginate(12)->withQueryString();

        return view('admin.users', compact('users', 'q', 'tab'));
    }

    public function storeUser(Request $request)
    {
        if (is_string($request->input('username'))) {
            $request->merge(['username' => strtolower(trim($request->input('username')))]);
        }
        $data = $request->validate([
            'username' => ['nullable', 'string', 'min:1', 'max:40', 'regex:/^[a-z0-9_.-]+$/', 'unique:users,username'],
            'name' => 'required|string|max:90', 'email' => 'required|email|max:180|unique:users,email',
            'role' => ['required', Rule::in(array_keys($request->user()->managedRoles()))], 'password' => 'required|string|min:8|max:72',
        ]);
        $user = new User;
        $user->fill($request->only('name', 'email', 'username', 'password'));
        $user->role = $data['role'];
        $user->save();

        return to_route('admin.users')->with('success', 'Akun baru dibuat.');
    }

    public function updateUser(Request $request, User $user)
    {
        abort_if(! $request->user()->canManageUser($user) || $user->archived_at !== null, 403);
        if (is_string($request->input('username'))) {
            $request->merge(['username' => strtolower(trim($request->input('username')))]);
        }
        $data = $request->validate([
            'username' => ['sometimes', 'required', 'string', 'min:1', 'max:40', 'regex:/^[a-z0-9_.-]+$/', Rule::unique('users', 'username')->ignore($user)],
            'name' => 'required|string|max:90', 'active' => 'required|boolean',
            'role' => ['required', Rule::in(array_keys($request->user()->managedRoles()))],
            'password' => 'nullable|string|min:8|max:72',
        ]);
        DB::transaction(function () use ($request, $user, $data) {
            $current = User::lockForUpdate()->findOrFail($user->id);
            abort_unless($request->user()->canManageUser($current), 403);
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
            $current->username = $data['username'] ?? $current->username;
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

    public function deleteUser(Request $request, User $user)
    {
        abort_if(! $request->user()->canManageUser($user) || $user->archived_at !== null, 403);

        DB::transaction(function () use ($request, $user) {
            $current = User::lockForUpdate()->findOrFail($user->id);
            abort_if(! $request->user()->canManageUser($current) || $current->archived_at !== null, 403);

            // Pertahankan ID dan riwayat pelapor, tetapi bebaskan email dan username.
            $current->archived_email = $current->email;
            $current->archived_username = $current->username;
            $oldEmail = $current->email;
            do {
                $alias = 'arsip-'.strtolower(Str::random(30));
                $aliasEmail = $alias.'@example.invalid';
            } while (User::where('username', $alias)->orWhere('email', $aliasEmail)->exists());
            $current->email = $aliasEmail;
            $current->username = $alias;
            $current->password = Str::random(64);
            $current->remember_token = null;
            $current->email_verified_at = null;
            $current->active = false;
            $current->archived_at = now();
            $current->save();

            // Petugas yang diarsipkan tidak dapat melanjutkan penanganan.
            $assigned = Ticket::where('assignee_id', $current->id)->whereIn('status', Ticket::ACTIVE);
            foreach ($assigned->get() as $ticket) {
                $ticket->events()->create(['user_id' => $request->user()->id, 'label' => 'Penugasan dilepas karena akun petugas diarsipkan']);
                \App\Services\AuditTrail::record('ticket.unassigned','ticket #'.$ticket->id,['assignee_id'=>['from'=>$current->id,'to'=>null],'status'=>['from'=>$ticket->status,'to'=>'open']]);
            }
            $assigned->update(['assignee_id' => null, 'status' => 'open']);

            DB::table('sessions')->where('user_id', $current->id)->delete();
            DB::table('password_reset_tokens')->where('email', $oldEmail)->delete();
            $current->alerts()->delete();
        });

        return to_route('admin.users')->with('success', 'Pengguna berhasil diarsipkan. Email dan username dapat digunakan kembali.');
    }

    public function restoreUser(Request $request, User $user)
    {
        abort_if(! $request->user()->canManageUser($user) || $user->archived_at === null, 403);
        if (is_string($request->input('username'))) {
            $request->merge(['username' => strtolower(trim($request->input('username')))]);
        }
        if (is_string($request->input('email'))) {
            $request->merge(['email' => trim($request->input('email'))]);
        }
        $data = $request->validate([
            'email' => ['required', 'email', 'max:180', Rule::unique('users', 'email')->ignore($user)],
            'username' => ['required', 'string', 'min:1', 'max:40', 'regex:/^[a-z0-9_.-]+$/', Rule::unique('users', 'username')->ignore($user)],
            'password' => ['required', 'string', 'min:8', 'max:72', 'confirmed'],
        ], [
            'email.unique' => 'Email sudah digunakan akun lain. Gunakan email berbeda.',
            'username.unique' => 'Username sudah digunakan akun lain. Pilih username berbeda.',
        ]);

        DB::transaction(function () use ($request, $user, $data) {
            $current = User::lockForUpdate()->findOrFail($user->id);
            abort_unless($request->user()->canManageUser($current), 403);
            abort_if(! $request->user()->canManageUser($current) || $current->archived_at === null, 403);
            // Jangan menimpa atau menggabungkan akun baru yang memakai kredensial lama.
            $current->email = $data['email'];
            $current->username = $data['username'];
            $current->password = $data['password'];
            $current->remember_token = null;
            $current->email_verified_at = null;
            $current->archived_at = null;
            $current->archived_email = null;
            $current->archived_username = null;
            $current->active = true;
            $current->save();
            DB::table('sessions')->where('user_id', $current->id)->delete();
            DB::table('password_reset_tokens')->where('email', $current->email)->delete();
        });

        return to_route('admin.users')->with('success', 'Pengguna telah dipulihkan. Akun dapat masuk dengan kata sandi baru.');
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
                $fields = [$t->number(), $t->created_at, $t->title, $t->category->name, $t->user->displayName(), $t->assignee?->displayName(),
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

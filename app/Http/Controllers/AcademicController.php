<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AcademicController extends Controller
{
    private const KEY = 'academic.demo.tickets';
    private const CATEGORIES = [1 => 'Jaringan', 2 => 'Perangkat', 3 => 'Akun'];

    public function index()
    {
        $results = json_decode(file_get_contents(base_path('docs/bukti-pengujian-akhir.json')), true, 512, JSON_THROW_ON_ERROR);
        return view('academic.index', compact('results'));
    }

    public function document(string $page)
    {
        [$title, $file] = match ($page) {
            'arsitektur' => ['Arsitektur & ERD', 'ARSITEKTUR.md'],
            'api' => ['Dokumentasi API', 'API.md'],
            'pengujian' => ['Hasil pengujian', 'PENGUJIAN-AKHIR.md'],
            'panduan' => ['Panduan demonstrasi', 'PORTAL-DOSEN.md'],
        };
        $html = Str::markdown(file_get_contents(base_path('docs/'.$file)), [
            'html_input' => 'strip', 'allow_unsafe_links' => false,
        ]);
        return view('academic.document', compact('title', 'html', 'page'));
    }

    private function categories()
    {
        return collect(self::CATEGORIES)->map(fn ($name, $id) => (object) compact('name', 'id'))->values();
    }

    private function item(int $id, string $title, string $priority, string $status, int $category, string $description): array
    {
        return [
            'id' => $id, 'title' => $title, 'priority' => $priority, 'status' => $status,
            'category_id' => $category, 'description' => $description, 'number' => 'DEMO-'.$id,
            'category' => self::CATEGORIES[$category], 'url' => route('academic.mvc').'#demo-'.$id,
            'priority_label' => Ticket::PRIORITIES[$priority], 'status_label' => Ticket::STATES[$status],
        ];
    }

    private function rows(Request $request): array
    {
        return $request->session()->get(self::KEY, [
            $this->item(3, 'Wi-Fi ruang kuliah terputus', 'high', 'open', 1, 'Data latihan koneksi jaringan kampus.'),
            $this->item(2, 'Proyektor tidak menampilkan gambar', 'medium', 'in_progress', 2, 'Data latihan gangguan proyektor.'),
            $this->item(1, 'Akun portal tidak dapat masuk', 'high', 'resolved', 3, 'Data latihan reset akses portal.'),
        ]);
    }

    public function mvc(Request $request)
    {
        return view('academic.mvc', ['rows' => $this->rows($request), 'categories' => $this->categories()]);
    }

    public function mvp()
    {
        return view('mvp.index', ['demo' => true, 'endpoint' => route('academic.api')]);
    }

    public function mvvm()
    {
        return view('mvvm.index', ['demo' => true, 'endpoint' => route('academic.api'), 'categories' => $this->categories()]);
    }

    public function list(Request $request)
    {
        $f = $request->validate([
            'q' => 'nullable|string|max:120', 'status' => ['nullable', Rule::in(array_keys(Ticket::STATES))],
            'priority' => ['nullable', Rule::in(array_keys(Ticket::PRIORITIES))], 'page' => 'nullable|integer|min:1|max:1000000',
        ]);
        $q = $f['q'] ?? '';
        $rows = collect($this->rows($request))->filter(fn ($t) =>
            (!$q || Str::contains(Str::lower($t['title'].' '.$t['number']), Str::lower($q))) &&
            (empty($f['status']) || $t['status'] === $f['status']) &&
            (empty($f['priority']) || $t['priority'] === $f['priority']));
        $page = (int) ($f['page'] ?? 1);
        return response()->json(['data' => $rows->forPage($page, 10)->values(),
            'meta' => ['current_page' => $page, 'last_page' => max(1, (int) ceil($rows->count() / 10)), 'total' => $rows->count()]]);
    }

    private function add(Request $request): array
    {
        $data = $request->validate([
            'title' => 'required|string|min:5|max:120', 'description' => 'required|string|min:10|max:2000',
            'category_id' => ['required','integer', Rule::in(array_keys(self::CATEGORIES))],
            'priority' => ['required', Rule::in(array_keys(Ticket::PRIORITIES))],
            'user_id' => 'prohibited', 'status' => 'prohibited', 'assignee_id' => 'prohibited',
        ]);
        $rows = $this->rows($request);
        if (count($rows) >= 30) {
            throw ValidationException::withMessages(['title' => 'Batas 30 tiket demo. Reset data melalui portal.']);
        }
        $id = max(array_column($rows, 'id')) + 1;
        $item = $this->item($id, $data['title'], $data['priority'], 'open', $data['category_id'], $data['description']);
        array_unshift($rows, $item);
        $request->session()->put(self::KEY, $rows);
        return $item;
    }

    public function store(Request $request)
    {
        return response()->json(['data' => $this->add($request)], 201);
    }

    public function storeMvc(Request $request)
    {
        $this->add($request);
        return to_route('academic.mvc')->with('success', 'Tiket demo berhasil ditambahkan.');
    }

    public function reset(Request $request)
    {
        $request->session()->forget(self::KEY);
        return to_route('academic.index')->with('success', 'Data demo kembali ke contoh awal.');
    }
}

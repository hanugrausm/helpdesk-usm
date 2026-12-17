<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AcademicController extends Controller
{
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
            'changelog' => ['Changelog', 'CHANGELOG.md'],
        };
        $html = Str::markdown(file_get_contents(base_path('docs/'.$file)), [
            'html_input' => 'strip', 'allow_unsafe_links' => false,
        ]);
        return view('academic.document', compact('title', 'html', 'page'));
    }

    private function categories()
    {
        return collect(\App\Services\AcademicLab::CATEGORIES)->map(fn ($name, $id) => (object) compact('name', 'id'))->values();
    }

    private function actor(Request $r, \App\Services\AcademicLab $lab)
    {
        $key=$r->validate(['actor'=>'nullable|string|in:alya,bima,admin,petugas'])['actor']??'alya';
        return $lab->actor($key);
    }

    public function mvc(Request $request, \App\Services\AcademicLab $lab)
    {
        return view('academic.mvc', ['rows' => $lab->list($lab->actor('alya'),[])['data'], 'categories' => $this->categories()]);
    }

    public function mvp()
    {
        return view('mvp.index', ['demo' => true, 'endpoint' => route('academic.api')]);
    }

    public function mvvm()
    {
        return view('mvvm.index', ['demo' => true, 'endpoint' => route('academic.api'), 'categories' => $this->categories()]);
    }

    public function lab()
    {
        return view('academic.lab', ['actors'=>\App\Services\AcademicLab::ACTORS,'categories'=>$this->categories()]);
    }

    public function list(Request $request, \App\Services\AcademicLab $lab)
    {
        $f = $request->validate([
            'q' => 'nullable|string|max:120', 'status' => ['nullable', Rule::in(array_keys(Ticket::STATES))],
            'priority' => ['nullable', Rule::in(array_keys(Ticket::PRIORITIES))], 'page' => 'nullable|integer|min:1|max:1000000',
        ]);
        return response()->json($lab->list($this->actor($request,$lab),$f));
    }

    public function store(Request $request, \App\Services\AcademicLab $lab)
    {
        return response()->json(['data'=>$lab->item($lab->create($this->actor($request,$lab),$lab->data($request)))],201);
    }

    public function detail(Request $request, \App\Services\AcademicLab $lab, int $id)
    {
        return response()->json(['data'=>$lab->item($lab->find($id,$this->actor($request,$lab)))]);
    }

    public function update(Request $request, \App\Services\AcademicLab $lab, int $id)
    {
        return response()->json(['data'=>$lab->item($lab->update($id,$this->actor($request,$lab),$lab->data($request)))]);
    }

    public function delete(Request $request, \App\Services\AcademicLab $lab, int $id)
    {
        $lab->delete($id,$this->actor($request,$lab));
        return response()->noContent();
    }

    public function transition(Request $request, \App\Services\AcademicLab $lab, int $id)
    {
        $d=$request->validate(['action'=>'required|in:assign,start,resolve,close,reopen','solution'=>'nullable|required_if:action,resolve|string|min:10|max:2000']);
        return response()->json(['data'=>$lab->item($lab->transition($id,$this->actor($request,$lab),$d['action'],$d['solution']??null))]);
    }

    public function storeMvc(Request $request, \App\Services\AcademicLab $lab)
    {
        $lab->create($lab->actor('alya'),$lab->data($request));
        return to_route('academic.mvc')->with('success', 'Tiket demo berhasil ditambahkan.');
    }

    public function reset(Request $request)
    {
        $request->session()->forget(\App\Services\AcademicLab::KEY);
        return to_route('academic.index')->with('success', 'Data demo kembali ke contoh awal.');
    }
}

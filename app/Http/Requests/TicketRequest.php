<?php

namespace App\Http\Requests;

use App\Models\Ticket;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->role === 'mahasiswa'
            && (! $this->route('ticket') || $this->user()->can('update', $this->route('ticket')));
    }

    public function rules(): array
    {
        return [
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'title' => ['required', 'string', 'min:5', 'max:120'],
            'description' => ['required', 'string', 'min:10', 'max:2000'],
            'priority' => ['required', Rule::in(array_keys(Ticket::PRIORITIES))],
            'location' => ['nullable', 'string', 'max:100'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
            'status' => ['prohibited'], 'assignee_id' => ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return [
            'category_id.*' => 'Pilih kategori yang tersedia.',
            'title.*' => 'Judul harus berisi 5–120 karakter.',
            'description.*' => 'Deskripsi harus berisi 10–2.000 karakter.',
            'priority.*' => 'Pilih prioritas rendah, sedang, atau tinggi.',
            'location.*' => 'Lokasi maksimal 100 karakter.',
            'attachment.*' => 'Gunakan berkas JPG, PNG, atau PDF maksimal 4 MB.',
            'status.prohibited' => 'Status hanya dapat diubah melalui alur penanganan tiket.',
            'assignee_id.prohibited' => 'Hanya administrator yang dapat menugaskan petugas.',
        ];
    }
}

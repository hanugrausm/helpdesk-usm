<?php

namespace App\Http\Requests;

use App\Models\Ticket;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TicketFilter extends FormRequest
{
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:120'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'status' => ['nullable', Rule::in(array_keys(Ticket::STATES))],
            'priority' => ['nullable', Rule::in(array_keys(Ticket::PRIORITIES))],
            'scope' => ['nullable', 'in:late,active,unassigned'],
            'page' => ['nullable', 'integer', 'min:1', 'max:1000000'],
        ];
    }
}

<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PrescriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('prescriptions.create') ?? false;
    }

    public function rules(): array
    {
        return [
            'visit_id' => ['required', 'exists:visits,id'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1', 'max:20'],
            'items.*.medicine_name' => ['required', 'string', 'max:150'],
            'items.*.dosage' => ['nullable', 'string', 'max:100'],
            'items.*.usage_rule' => ['nullable', 'string', 'max:150'],
            'items.*.quantity' => ['required', 'integer', 'between:1,999'],
            'items.*.unit' => ['nullable', 'string', 'max:30'],
            'items.*.notes' => ['nullable', 'string', 'max:255'],
        ];
    }
}
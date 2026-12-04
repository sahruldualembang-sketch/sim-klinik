<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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
            // Iterasi resep (N-1): boleh diulang + jumlah pengulangan 1..5.
            'is_repeatable' => ['nullable', 'boolean'],
            'repeat_count' => ['nullable', 'integer', 'between:1,5', Rule::requiredIf(fn () => $this->boolean('is_repeatable'))],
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
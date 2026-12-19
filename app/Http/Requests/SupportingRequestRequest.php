<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SupportingRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('supporting.create') ?? false;
    }

    public function rules(): array
    {
        return [
            'visit_id' => ['required', 'exists:visits,id'],
            'type' => ['required', 'in:lab,radiologi'],
            'examination_name' => ['required', 'string', 'max:150'],
            'symptoms' => ['nullable', 'string', 'max:1000'],
            'entry_reason' => ['nullable', 'string', 'max:1000'],
            'clinical_notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
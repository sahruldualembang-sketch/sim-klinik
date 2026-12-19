<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PatientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->isMethod('post')
            ? ($this->user()?->can('patients.create') ?? false)
            : ($this->user()?->can('patients.update') ?? false);
    }

    public function rules(): array
    {
        $patient = $this->route('patient');

        return [
            'name' => ['required', 'string', 'max:120'],
            'nik' => ['nullable', 'digits:16', Rule::unique('patients', 'nik')->ignore($patient?->id)],
            'bpjs_number' => ['nullable', 'string', 'max:30'],
            'birth_date' => ['required', 'date', 'before:today'],
            'gender' => ['required', 'in:L,P'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:120'],
            'address' => ['nullable', 'string', 'max:500'],
            'city' => ['nullable', 'string', 'max:80'],
            'blood_type' => ['nullable', 'in:A,B,AB,O'],
            'responsible_name' => ['nullable', 'string', 'max:120'],
            'responsible_relation' => ['nullable', 'string', 'max:40'],
            'responsible_phone' => ['nullable', 'string', 'max:30'],
            'allergies' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['is_active' => $this->boolean('is_active', true)]);
    }
}
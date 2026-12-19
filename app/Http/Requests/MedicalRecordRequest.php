<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MedicalRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('medical-records.update') ?? false;
    }

    public function rules(): array
    {
        $visit = $this->route('visit');
        $existingDate = $visit?->medicalRecord?->follow_up_date?->format('Y-m-d');
        $followUpRules = ['nullable', 'date'];

        if (! $existingDate || $this->input('follow_up_date') !== $existingDate) {
            $followUpRules[] = 'after_or_equal:today';
        }

        return [
            'subjective' => ['nullable', 'string', 'max:5000'],
            'objective' => ['nullable', 'string', 'max:5000'],
            'assessment' => ['nullable', 'string', 'max:5000'],
            'plan' => ['nullable', 'string', 'max:5000'],
            'diagnosis' => ['nullable', 'required_if:status,final', 'string', 'max:255'],
            'icd10_code' => ['nullable', 'string', 'max:12'],
            'physical_exam' => ['nullable', 'string', 'max:5000'],
            'disease_history' => ['nullable', 'string', 'max:5000'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'follow_up_date' => $followUpRules,
            'status' => ['required', 'in:draft,final'],
            'reason' => ['nullable', 'string', 'min:5', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'diagnosis.required_if' => 'Diagnosis wajib diisi sebelum rekam medis difinalkan.',
        ];
    }
}
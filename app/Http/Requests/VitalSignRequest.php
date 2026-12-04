<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class VitalSignRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('vitals.create') ?? false;
    }

    public function rules(): array
    {
        return [
            'systolic' => ['nullable', 'integer', 'between:50,260'],
            'diastolic' => ['nullable', 'integer', 'between:30,180'],
            'temperature' => ['nullable', 'numeric', 'between:30,45'],
            'pulse' => ['nullable', 'integer', 'between:30,220'],
            'respiration' => ['nullable', 'integer', 'between:5,60'],
            'weight' => ['nullable', 'numeric', 'between:1,400'],
            'height' => ['nullable', 'numeric', 'between:30,250'],
            'chief_complaint' => ['required', 'string', 'max:1000'],
            'nursing_notes' => ['nullable', 'string', 'max:1500'],
        ];
    }
}
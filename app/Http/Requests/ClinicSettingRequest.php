<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ClinicSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('settings.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'tagline' => ['nullable', 'string', 'max:200'],
            'address' => ['nullable', 'string', 'max:500'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:120'],
            'website' => ['nullable', 'url', 'max:150'],
            'sip_number' => ['nullable', 'string', 'max:100'],
            'rm_prefix' => ['required', 'string', 'max:12', 'alpha_dash'],
            'invoice_prefix' => ['required', 'string', 'max:12', 'alpha_dash'],
            'prescription_prefix' => ['required', 'string', 'max:12', 'alpha_dash'],
            'queue_prefix' => ['required', 'string', 'max:4', 'alpha'],
            'announce_template' => ['nullable', 'string', 'max:300'],
            'announce_test_text' => ['nullable', 'string', 'max:300'],
            'announce_doctor' => ['sometimes', 'boolean'],
            'timezone' => ['required', 'timezone'],
            'operational_hours' => ['nullable', 'array'],
            'operational_hours.*' => ['nullable', 'string', 'max:50'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:1024'],
        ];
    }
}
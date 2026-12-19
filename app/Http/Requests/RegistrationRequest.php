<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('registrations.create') ?? false;
    }

    public function rules(): array
    {
        return [
            'mode' => ['required', 'in:existing,new'],
            'patient_id' => ['required_if:mode,existing', 'nullable', 'exists:patients,id'],
            'polyclinic_id' => ['required', 'exists:polyclinics,id'],
            'doctor_id' => ['required', 'exists:doctors,id'],
            'visit_type' => ['required', 'in:umum,asuransi,kontrol'],
            'bpjs_number' => ['nullable', 'string', 'max:30'],
            'complaint' => ['nullable', 'string', 'max:1000'],

            'name' => ['required_if:mode,new', 'nullable', 'string', 'max:120'],
            'nik' => ['nullable', 'digits:16', 'unique:patients,nik'],
            'birth_date' => ['required_if:mode,new', 'nullable', 'date', 'before:today'],
            'gender' => ['required_if:mode,new', 'nullable', 'in:L,P'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:500'],
            'allergies' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'patient_id.required_if' => 'Pilih pasien yang akan didaftarkan.',
            'doctor_id.required' => 'Pilih dokter yang bertugas.',
        ];
    }
}
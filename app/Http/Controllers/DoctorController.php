<?php

namespace App\Http\Controllers;

use App\Models\Doctor;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DoctorController extends Controller
{
    public function store(Request $request)
    {
        abort_unless($request->user()->can('settings.manage'), 403);

        $data = $request->validate([
            'user_id' => ['required', 'exists:users,id', Rule::unique('doctors', 'user_id')],
            'polyclinic_id' => ['nullable', 'exists:polyclinics,id'],
            'specialization' => ['nullable', 'string', 'max:120'],
            'sip_number' => ['nullable', 'string', 'max:50', Rule::unique('doctors', 'sip_number')],
            'str_number' => ['nullable', 'string', 'max:50', Rule::unique('doctors', 'str_number')],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $user = User::query()->findOrFail($data['user_id']);

        if (! $user->hasRole('dokter')) {
            return back()->withInput()->withErrors([
                'user_id' => 'Akun yang dipilih harus memiliki peran Dokter.',
            ]);
        }

        if (! $user->is_active) {
            return back()->withInput()->withErrors([
                'user_id' => 'Akun dokter yang dipilih tidak aktif.',
            ]);
        }

        $doctor = Doctor::query()->create([
            'user_id' => $user->id,
            'polyclinic_id' => $data['polyclinic_id'] ?? null,
            'specialization' => $data['specialization'] ?? null,
            'sip_number' => $data['sip_number'] ?? null,
            'str_number' => $data['str_number'] ?? null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        activity('dokter')
            ->performedOn($doctor)
            ->causedBy($request->user())
            ->withProperties(['user' => $user->name, 'polyclinic_id' => $doctor->polyclinic_id])
            ->event('created')
            ->log('Membuat profil dokter');

        return redirect()->route('settings.edit', ['tab' => 'dokter'])
            ->with('success', "Profil dokter {$user->name} berhasil dibuat.");
    }

    public function update(Request $request, Doctor $doctor)
    {
        abort_unless($request->user()->can('settings.manage'), 403);

        $data = $request->validate([
            'polyclinic_id' => ['nullable', 'exists:polyclinics,id'],
            'specialization' => ['nullable', 'string', 'max:120'],
            'sip_number' => ['nullable', 'string', 'max:50', Rule::unique('doctors', 'sip_number')->ignore($doctor->id)],
            'str_number' => ['nullable', 'string', 'max:50', Rule::unique('doctors', 'str_number')->ignore($doctor->id)],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $doctor->update([
            'polyclinic_id' => $data['polyclinic_id'] ?? null,
            'specialization' => $data['specialization'] ?? null,
            'sip_number' => $data['sip_number'] ?? null,
            'str_number' => $data['str_number'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ]);

        if (! $doctor->is_active) {
            $doctor->schedules()->update(['is_active' => false]);
        }

        activity('dokter')
            ->performedOn($doctor)
            ->causedBy($request->user())
            ->withProperties(['is_active' => $doctor->is_active, 'polyclinic_id' => $doctor->polyclinic_id])
            ->event('updated')
            ->log('Memperbarui profil dokter');

        return redirect()->route('settings.edit', ['tab' => 'dokter'])
            ->with('success', 'Profil dokter berhasil diperbarui.');
    }

    public function destroy(Request $request, Doctor $doctor)
    {
        abort_unless($request->user()->can('settings.manage'), 403);

        if ($doctor->visits()->exists()) {
            $doctor->update(['is_active' => false]);
            $doctor->schedules()->update(['is_active' => false]);

            activity('dokter')
                ->performedOn($doctor)
                ->causedBy($request->user())
                ->event('deactivated')
                ->log('Menonaktifkan profil dokter karena memiliki riwayat kunjungan');

            return redirect()->route('settings.edit', ['tab' => 'dokter'])
                ->with('warning', 'Dokter memiliki riwayat kunjungan, sehingga dinonaktifkan (tidak dihapus) agar riwayat tetap utuh.');
        }

        activity('dokter')
            ->performedOn($doctor)
            ->causedBy($request->user())
            ->event('deleted')
            ->log('Menghapus profil dokter');

        $doctor->delete();

        return redirect()->route('settings.edit', ['tab' => 'dokter'])
            ->with('success', 'Profil dokter berhasil dihapus.');
    }
}

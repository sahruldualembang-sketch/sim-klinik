<?php

namespace App\Http\Controllers;

use App\Models\Doctor;
use App\Models\DoctorSchedule;
use App\Models\DoctorScheduleOverride;
use App\Models\Polyclinic;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ScheduleController extends Controller
{
    public function index()
    {
        abort_unless(auth()->user()->can('schedules.view'), 403);

        $doctors = Doctor::query()
            ->active()
            ->with(['user', 'polyclinic', 'schedules' => fn ($query) => $query->orderBy('day_of_week')->orderBy('start_time')])
            ->get();

        $overrides = DoctorScheduleOverride::query()
            ->with('doctor.user')
            ->whereDate('date', '>=', today())
            ->orderBy('date')
            ->limit(15)
            ->get();

        $polyclinics = Polyclinic::query()->active()->get();
        $days = DoctorSchedule::$days;

        return view('schedules.index', compact('doctors', 'overrides', 'polyclinics', 'days'));
    }

    public function store(Request $request)
    {
        abort_unless($request->user()->can('schedules.manage'), 403);

        $data = $request->validate([
            'doctor_id' => ['required', 'exists:doctors,id'],
            'polyclinic_id' => ['required', 'exists:polyclinics,id'],
            'day_of_week' => ['required', 'integer', 'between:0,6'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'quota' => ['required', 'integer', 'between:1,200'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        DoctorSchedule::query()->create($data + ['is_active' => true]);

        return back()->with('success', 'Jadwal praktik berhasil ditambahkan.');
    }

    public function update(Request $request, DoctorSchedule $schedule)
    {
        abort_unless($request->user()->can('schedules.manage'), 403);

        $data = $request->validate([
            'polyclinic_id' => ['required', 'exists:polyclinics,id'],
            'day_of_week' => ['required', 'integer', 'between:0,6'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'quota' => ['required', 'integer', 'between:1,200'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $schedule->update($data + ['is_active' => $request->boolean('is_active')]);

        return back()->with('success', 'Jadwal praktik berhasil diperbarui.');
    }

    public function destroy(DoctorSchedule $schedule)
    {
        abort_unless(auth()->user()->can('schedules.manage'), 403);

        $schedule->delete();

        return back()->with('success', 'Jadwal praktik dihapus.');
    }

    public function storeOverride(Request $request)
    {
        abort_unless($request->user()->can('schedules.manage'), 403);

        $data = $request->validate([
            'doctor_id' => ['required', 'exists:doctors,id'],
            'date' => ['required', 'date', 'after_or_equal:today'],
            'is_available' => ['required', 'boolean'],
            'start_time' => ['nullable', 'required_if:is_available,1', 'date_format:H:i'],
            'end_time' => ['nullable', 'required_if:is_available,1', 'date_format:H:i', 'after:start_time'],
            'quota' => ['nullable', 'integer', 'between:1,200'],
            'reason' => ['nullable', 'string', 'max:200'],
        ]);

        $override = DoctorScheduleOverride::query()
            ->where('doctor_id', $data['doctor_id'])
            ->whereDate('date', $data['date'])
            ->first();

        $attributes = [
            'is_available' => $request->boolean('is_available'),
            'start_time' => $data['start_time'] ?? null,
            'end_time' => $data['end_time'] ?? null,
            'quota' => $data['quota'] ?? null,
            'reason' => $data['reason'] ?? null,
        ];

        if ($override) {
            $override->update($attributes);
        } else {
            DoctorScheduleOverride::query()->create($attributes + [
                'doctor_id' => $data['doctor_id'],
                'date' => $data['date'],
            ]);
        }

        return back()->with('success', 'Penyesuaian jadwal berhasil disimpan.');
    }

    public function destroyOverride(DoctorScheduleOverride $override)
    {
        abort_unless(auth()->user()->can('schedules.manage'), 403);

        $override->delete();

        return back()->with('success', 'Penyesuaian jadwal dihapus.');
    }
}
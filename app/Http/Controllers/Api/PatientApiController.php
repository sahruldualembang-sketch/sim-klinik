<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Patient;
use App\Support\DoctorDataScope;
use Illuminate\Http\Request;

class PatientApiController extends Controller
{
    use DoctorDataScope;

    public function index(Request $request)
    {
        abort_unless($request->user()->can('patients.view'), 403);

        $q = trim((string) $request->query('q'));
        $perPage = max(1, min(50, (int) $request->query('per_page', 20)));

        $query = Patient::query()
            ->when($q !== '', fn ($query) => $query->where(fn ($sub) => $sub->where('name', 'like', "%{$q}%")->orWhere('no_rm', 'like', "%{$q}%")->orWhere('nik', 'like', "%{$q}%")));

        $this->scopePatientRecords($query);

        $patients = $query
            ->orderBy('name')
            ->paginate($perPage);

        return response()->json([
            'data' => $patients->getCollection()->map(fn (Patient $patient) => $this->transform($patient)),
            'meta' => [
                'current_page' => $patients->currentPage(),
                'last_page' => $patients->lastPage(),
                'total' => $patients->total(),
            ],
        ]);
    }

    public function show(Request $request, Patient $patient)
    {
        abort_unless($request->user()->can('patients.view'), 403);
        abort_if($patient->trashed(), 404);
        $this->ensureDoctorOwns($patient);

        return response()->json(['data' => $this->transform($patient)]);
    }

    protected function transform(Patient $patient): array
    {
        return [
            'id' => $patient->id,
            'no_rm' => $patient->no_rm,
            'nik' => $patient->nik,
            'name' => $patient->name,
            'birth_date' => $patient->birth_date?->toDateString(),
            'gender' => $patient->gender,
            'phone' => $patient->phone,
            'address' => $patient->address,
            'allergies' => $patient->allergies,
            'is_active' => $patient->is_active,
        ];
    }
}
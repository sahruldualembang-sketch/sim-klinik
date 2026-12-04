<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Patient;
use Illuminate\Http\Request;

class PatientApiController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));

        $patients = Patient::query()
            ->when($q !== '', fn ($query) => $query->where(fn ($sub) => $sub->where('name', 'like', "%{$q}%")->orWhere('no_rm', 'like', "%{$q}%")->orWhere('nik', 'like', "%{$q}%")))
            ->orderBy('name')
            ->paginate(min(50, (int) $request->query('per_page', 20)));

        return response()->json([
            'data' => $patients->getCollection()->map(fn (Patient $patient) => $this->transform($patient)),
            'meta' => [
                'current_page' => $patients->currentPage(),
                'last_page' => $patients->lastPage(),
                'total' => $patients->total(),
            ],
        ]);
    }

    public function show(Patient $patient)
    {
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
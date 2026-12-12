<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Visit;
use App\Support\DoctorDataScope;
use Illuminate\Http\Request;

class VisitApiController extends Controller
{
    use DoctorDataScope;

    public function show(Request $request, Visit $visit)
    {
        $user = $request->user();
        abort_unless(
            $user->can('queues.view') || $user->can('registrations.view') || $user->can('medical-records.view'),
            403
        );
        $this->ensureDoctorOwns($visit);

        $visit->load(['patient', 'polyclinic', 'doctor.user', 'invoice']);

        return response()->json([
            'data' => [
                'id' => $visit->id,
                'no_kunjungan' => $visit->no_kunjungan,
                'visit_date' => $visit->visit_date?->toDateString(),
                'queue_code' => $visit->queue_code,
                'status' => $visit->status,
                'status_label' => $visit->status_label,
                'patient' => [
                    'no_rm' => $visit->patient?->no_rm,
                    'name' => $visit->patient?->name,
                ],
                'polyclinic' => $visit->polyclinic?->name,
                'doctor' => $visit->doctor?->user?->name,
                'invoice' => ($user->can('invoices.view') && $visit->invoice) ? [
                    'no_invoice' => $visit->invoice->no_invoice,
                    'grand_total' => (float) $visit->invoice->grand_total,
                    'status' => $visit->invoice->status,
                ] : null,
            ],
        ]);
    }
}
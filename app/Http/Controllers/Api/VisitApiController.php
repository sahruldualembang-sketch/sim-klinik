<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Visit;

class VisitApiController extends Controller
{
    public function show(Visit $visit)
    {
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
                'invoice' => $visit->invoice ? [
                    'no_invoice' => $visit->invoice->no_invoice,
                    'grand_total' => (float) $visit->invoice->grand_total,
                    'status' => $visit->invoice->status,
                ] : null,
            ],
        ]);
    }
}
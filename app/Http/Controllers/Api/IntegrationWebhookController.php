<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\IntegrationLog;
use App\Models\Prescription;
use App\Models\SupportingRequest;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class IntegrationWebhookController extends Controller
{
    public function handle(Request $request)
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(['apotek', 'lab', 'radiologi'])],
            'reference' => ['required', 'string', 'max:40'],
            'status' => ['required', 'string', 'max:30'],
            'payload' => ['nullable', 'array'],
        ]);

        $subject = null;
        $lockedFinal = false;
        $finalStatuses = ['terverifikasi', 'diserahkan', 'batal'];

        if ($data['type'] === 'apotek') {
            $subject = Prescription::query()->where('no_resep', $data['reference'])->first();
            if ($subject) {
                if (in_array($subject->status, $finalStatuses, true)) {
                    $lockedFinal = true;
                } else {
                    $map = ['diproses' => 'diproses', 'siap' => 'siap', 'diserahkan' => 'diserahkan', 'batal' => 'batal'];
                    if (isset($map[$data['status']])) {
                        $subject->update([
                            'status' => $map[$data['status']],
                            'dispensed_at' => $map[$data['status']] === 'diserahkan' ? now() : $subject->dispensed_at,
                        ]);
                    }
                }
            }
        } else {
            $subject = SupportingRequest::query()
                ->where('no_permintaan', $data['reference'])
                ->where('type', $data['type'])
                ->first();
            if ($subject) {
                if (in_array($subject->status, $finalStatuses, true)) {
                    $lockedFinal = true;
                } else {
                    $map = ['diproses' => 'diproses', 'selesai' => 'selesai', 'terverifikasi' => 'terverifikasi', 'batal' => 'batal'];
                    if (isset($map[$data['status']])) {
                        $subject->update([
                            'status' => $map[$data['status']],
                            'verified_at' => $map[$data['status']] === 'terverifikasi' ? ($subject->verified_at ?? now()) : $subject->verified_at,
                        ]);
                    }
                }
            }
        }

        $statusCode = ! $subject ? 404 : ($lockedFinal ? 422 : 200);
        $errorMessage = ! $subject
            ? 'Referensi tidak ditemukan.'
            : ($lockedFinal ? 'Status final tidak dapat diubah melalui webhook.' : null);

        $log = IntegrationLog::query()->create([
            'integration_config_id' => null,
            'direction' => 'inbound',
            'endpoint' => $request->path(),
            'method' => $request->method(),
            'request_payload' => $request->all(),
            'response_payload' => ['matched' => (bool) $subject, 'locked' => $lockedFinal],
            'status_code' => $statusCode,
            'status' => $statusCode === 200 ? 'success' : 'failed',
            'retry_count' => 0,
            'error_message' => $errorMessage,
        ]);

        if (! $subject) {
            return response()->json(['message' => 'Referensi tidak ditemukan.', 'log_id' => $log->id], 404);
        }

        if ($lockedFinal) {
            return response()->json(['message' => $errorMessage, 'log_id' => $log->id], 422);
        }

        return response()->json(['message' => 'Status diperbarui.', 'log_id' => $log->id]);
    }
}
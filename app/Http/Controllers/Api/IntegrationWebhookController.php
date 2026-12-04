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

        if ($data['type'] === 'apotek') {
            $subject = Prescription::query()->where('no_resep', $data['reference'])->first();
            if ($subject) {
                $map = ['diproses' => 'diproses', 'siap' => 'siap', 'diserahkan' => 'diserahkan', 'batal' => 'batal'];
                if (isset($map[$data['status']])) {
                    $subject->update([
                        'status' => $map[$data['status']],
                        'dispensed_at' => $map[$data['status']] === 'diserahkan' ? now() : $subject->dispensed_at,
                    ]);
                }
            }
        } else {
            $subject = SupportingRequest::query()->where('no_permintaan', $data['reference'])->first();
            if ($subject) {
                $map = ['diproses' => 'diproses', 'selesai' => 'selesai', 'terverifikasi' => 'terverifikasi', 'batal' => 'batal'];
                if (isset($map[$data['status']])) {
                    $subject->update(['status' => $map[$data['status']]]);
                }
            }
        }

        $log = IntegrationLog::query()->create([
            'integration_config_id' => null,
            'direction' => 'inbound',
            'endpoint' => $request->path(),
            'method' => $request->method(),
            'request_payload' => $request->all(),
            'response_payload' => ['matched' => (bool) $subject],
            'status_code' => $subject ? 200 : 404,
            'status' => $subject ? 'success' : 'failed',
            'retry_count' => 0,
            'error_message' => $subject ? null : 'Referensi tidak ditemukan.',
        ]);

        if (! $subject) {
            return response()->json(['message' => 'Referensi tidak ditemukan.', 'log_id' => $log->id], 404);
        }

        return response()->json(['message' => 'Status diperbarui.', 'log_id' => $log->id]);
    }
}
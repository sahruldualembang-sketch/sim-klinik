<?php

namespace App\Http\Controllers;

use App\Models\IntegrationConfig;
use App\Models\IntegrationLog;
use Illuminate\Http\Request;

class IntegrationController extends Controller
{
    public function index()
    {
        abort_unless(auth()->user()->can('integrations.view'), 403);

        // Kartu bertipe apotek dan asuransi/BPJS disembunyikan dari daftar:
        // klinik berdiri sendiri tanpa apotek internal dan belum ada arahan
        // soal BPJS. Konfigurasi tetap ada di database dan kode (tipe, seed,
        // webhook) sehingga bisa ditampilkan lagi bila dibutuhkan.
        $hiddenTypes = ['apotek', 'asuransi'];

        $configs = IntegrationConfig::query()
            ->whereNotIn('type', $hiddenTypes)
            ->with(['logs' => fn ($query) => $query->limit(10)])
            ->get();
        $logs = IntegrationLog::query()->with('config')->latest()->limit(12)->get();

        $stats = [
            'total' => $configs->count(),
            'active' => $configs->where('is_active', true)->count(),
            'configured' => $configs->filter(fn ($config) => filled($config->base_url))->count(),
            'logs_today' => IntegrationLog::query()->whereDate('created_at', today())->count(),
        ];

        return view('integrations.index', compact('configs', 'logs', 'stats'));
    }

    public function update(Request $request, IntegrationConfig $integration)
    {
        abort_unless($request->user()->can('integrations.manage'), 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'base_url' => ['nullable', 'url', 'max:150'],
            'api_key' => ['nullable', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
            'timeout' => ['nullable', 'integer', 'between:1,60'],
            'retry' => ['nullable', 'integer', 'between:0,5'],
        ]);

        $payload = [
            'name' => $data['name'],
            'base_url' => $data['base_url'] ?? null,
            'is_active' => $request->boolean('is_active'),
            'settings' => [
                'timeout' => (int) ($data['timeout'] ?? 15),
                'retry' => (int) ($data['retry'] ?? 3),
            ],
        ];

        if (! empty($data['api_key'])) {
            $payload['api_key'] = $data['api_key'];
        }

        $integration->update($payload);

        activity('integrasi')
            ->performedOn($integration)
            ->causedBy($request->user())
            ->withProperties(['type' => $integration->type, 'active' => $payload['is_active']])
            ->log('Memperbarui konfigurasi integrasi');

        return back()->with('success', "Konfigurasi {$integration->name} berhasil disimpan.");
    }

    public function toggle(IntegrationConfig $integration)
    {
        abort_unless(auth()->user()->can('integrations.manage'), 403);

        if (! $integration->is_active && (! $integration->base_url || ! $integration->api_key)) {
            return back()->with('error', 'Lengkapi URL dan API key sebelum mengaktifkan integrasi.');
        }

        $integration->update(['is_active' => ! $integration->is_active]);

        return back()->with('success', "Integrasi {$integration->name} ".($integration->is_active ? 'diaktifkan' : 'dinonaktifkan').'.');
    }

    /**
     * Validasi konfigurasi tanpa melakukan panggilan jaringan nyata. Status ini
     * tidak boleh dianggap sebagai bukti koneksi berhasil ke sistem eksternal.
     */
    public function test(IntegrationConfig $integration)
    {
        abort_unless(auth()->user()->can('integrations.manage'), 403);

        $complete = filled($integration->base_url) && filled($integration->api_key);
        $status = $complete ? 'validated' : 'incomplete';

        $integration->update([
            'last_tested_at' => now(),
            'last_test_status' => $status,
        ]);

        IntegrationLog::query()->create([
            'integration_config_id' => $integration->id,
            'direction' => 'outbound',
            'endpoint' => $integration->base_url ?: '-',
            'method' => 'GET',
            'request_payload' => ['action' => 'config-check'],
            'response_payload' => ['complete' => $complete],
            'status' => $status,
            'retry_count' => 0,
            'error_message' => $complete ? null : 'URL atau API key belum lengkap.',
        ]);

        return back()->with('success', $complete
            ? 'Konfigurasi lengkap dan valid secara format. Panggilan jaringan nyata belum dijalankan pada lingkungan ini.'
            : 'Konfigurasi belum lengkap. Isi URL dan API key terlebih dahulu.');
    }

    public function logs(Request $request)
    {
        abort_unless(auth()->user()->can('integrations.view'), 403);

        $logs = IntegrationLog::query()
            ->with('config')
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->query('status')))
            ->when($request->filled('config'), fn ($query) => $query->where('integration_config_id', $request->query('config')))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $configs = IntegrationConfig::query()
            ->whereNotIn('type', ['apotek', 'asuransi'])
            ->orderBy('name')
            ->get();

        return view('integrations.logs', compact('logs', 'configs'));
    }
}
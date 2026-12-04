<?php

namespace App\Services;

use App\Models\MedicalRecord;
use App\Models\Visit;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class NotificationService
{
    /**
     * Kirim satu pesan ke nomor HP pasien lewat channel aktif.
     * Tidak pernah melempar exception ke pemanggil: kegagalan
     * dicatat di log dan dikembalikan sebagai false.
     */
    public function send(string $phone, string $message): bool
    {
        $phone = trim($phone);

        if ($phone === '' || trim($message) === '') {
            return false;
        }

        $channel = config('notifications.channel', 'log');

        if ($channel === 'whatsapp_webhook') {
            return $this->sendViaWebhook($phone, $message);
        }

        if ($channel !== 'log') {
            Log::warning('Channel notifikasi tidak dikenal, pesan tidak dikirim.', [
                'channel' => $channel,
                'phone' => $phone,
            ]);

            return false;
        }

        Log::info($message, [
            'channel' => 'log',
            'phone' => $phone,
        ]);

        return true;
    }

    /**
     * Pengingat jadwal kontrol besok untuk satu rekam medis.
     * Mengembalikan false bila pasien tidak punya nomor HP.
     */
    public function notifyControlReminder(MedicalRecord $record): bool
    {
        $patient = $record->patient;
        $phone = trim((string) ($patient?->phone ?? ''));

        if ($phone === '') {
            return false;
        }

        $date = $record->follow_up_date
            ? $record->follow_up_date->locale('id')->translatedFormat('l, j F Y')
            : 'sesuai jadwal';

        $doctor = $record->doctor?->user?->name;
        $clinic = setting('name') ?: config('app.name', 'SIM-Klinik');

        $message = "Halo {$patient->name}, ini pengingat jadwal kontrol Anda di {$clinic} besok, {$date}"
            . ($doctor ? " dengan {$doctor}." : '.')
            . ' Mohon datang sesuai jadwal dan bawa kartu berobat Anda. Terima kasih.';

        return $this->send($phone, $message);
    }

    /**
     * Pemberitahuan bahwa nomor antrean pasien sedang dipanggil.
     * Dipakai oleh QueueController saat memanggil antrean (hook oleh
     * agen induk); service ini hanya mengirim pesannya.
     */
    public function notifyPatientCalled(Visit $visit): bool
    {
        $patient = $visit->patient;
        $phone = trim((string) ($patient?->phone ?? ''));

        if ($phone === '') {
            return false;
        }

        $clinic = setting('name') ?: config('app.name', 'SIM-Klinik');
        $poli = $visit->polyclinic?->name ?? 'poli';

        $message = "Halo {$patient->name}, nomor antrean Anda {$visit->queue_code} ({$poli}) di {$clinic} sedang dipanggil. Silakan segera menuju ruang pemeriksaan. Terima kasih.";

        return $this->send($phone, $message);
    }

    protected function sendViaWebhook(string $phone, string $message): bool
    {
        $url = (string) config('notifications.whatsapp.webhook_url', '');
        $token = (string) config('notifications.whatsapp.token', '');

        if ($url === '') {
            Log::warning('Channel whatsapp_webhook aktif tetapi NOTIFY_WA_WEBHOOK_URL belum diisi; pesan tidak dikirim.', [
                'phone' => $phone,
            ]);

            return false;
        }

        try {
            $response = Http::timeout((int) config('notifications.whatsapp.timeout', 10))
                ->when($token !== '', fn ($http) => $http->withToken($token))
                ->post($url, ['phone' => $phone, 'message' => $message]);

            if (! $response->successful()) {
                Log::warning('Pengiriman notifikasi WhatsApp gagal.', [
                    'phone' => $phone,
                    'status' => $response->status(),
                ]);

                return false;
            }

            return true;
        } catch (Throwable $e) {
            Log::warning('Pengiriman notifikasi WhatsApp gagal: '.$e->getMessage(), [
                'phone' => $phone,
            ]);

            return false;
        }
    }
}

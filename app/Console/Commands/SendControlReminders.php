<?php

namespace App\Console\Commands;

use App\Models\MedicalRecord;
use App\Models\Visit;
use App\Services\NotificationService;
use Illuminate\Console\Command;

class SendControlReminders extends Command
{
    protected $signature = 'notify:control-reminders';

    protected $description = 'Kirim pengingat jadwal kontrol besok ke nomor HP pasien';

    public function handle(NotificationService $notifications): int
    {
        $tomorrow = today()->addDay();

        $records = MedicalRecord::query()
            ->whereDate('follow_up_date', $tomorrow->toDateString())
            ->whereHas('visit', fn ($query) => $query->where('status', '!=', Visit::STATUS_BATAL))
            ->whereHas('patient', fn ($query) => $query->whereNull('deleted_at')->where('is_active', true))
            ->with(['patient', 'doctor.user'])
            ->get();

        $sent = 0;
        $failed = 0;

        foreach ($records as $record) {
            if ($notifications->notifyControlReminder($record)) {
                $sent++;
            } else {
                $failed++;
                $this->warn("Gagal mengirim pengingat untuk pasien {$record->patient?->name} (RM {$record->patient?->no_rm}).");
            }
        }

        $this->info("Pengingat kontrol {$tomorrow->locale('id')->translatedFormat('j F Y')}: terkirim {$sent}, gagal {$failed}, total {$records->count()}.");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}

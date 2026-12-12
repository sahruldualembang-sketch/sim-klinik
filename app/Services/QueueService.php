<?php

namespace App\Services;

use App\Models\DoctorSchedule;
use App\Models\DoctorScheduleOverride;
use App\Models\Visit;
use Carbon\CarbonInterface;

class QueueService
{
    /**
     * Jadwal efektif dokter pada tanggal tertentu (override cuti/insidental menang).
     */
    public function effectiveSchedule(int $doctorId, CarbonInterface $date): ?array
    {
        $override = DoctorScheduleOverride::query()
            ->where('doctor_id', $doctorId)
            ->whereDate('date', $date->toDateString())
            ->first();

        if ($override) {
            return [
                'start_time' => $override->start_time,
                'end_time' => $override->end_time,
                'quota' => $override->quota ?? 0,
                'available' => $override->is_available,
                'source' => 'override',
                'reason' => $override->reason,
            ];
        }

        $schedule = DoctorSchedule::query()
            ->where('doctor_id', $doctorId)
            ->where('day_of_week', $date->dayOfWeek)
            ->where('is_active', true)
            ->first();

        if (! $schedule) {
            return null;
        }

        return [
            'start_time' => $schedule->start_time,
            'end_time' => $schedule->end_time,
            'quota' => $schedule->quota,
            'available' => true,
            'source' => 'schedule',
            'reason' => null,
        ];
    }

    public function nextQueueNumber(int $polyclinicId, ?CarbonInterface $date = null): int
    {
        $date ??= today();

        return ((int) Visit::query()
            ->whereDate('visit_date', $date->toDateString())
            ->where('polyclinic_id', $polyclinicId)
            ->lockForUpdate()
            ->max('queue_number')) + 1;
    }

    public function bookedCount(int $doctorId, CarbonInterface $date): int
    {
        return Visit::query()
            ->where('doctor_id', $doctorId)
            ->whereDate('visit_date', $date->toDateString())
            ->where('status', '!=', Visit::STATUS_BATAL)
            ->lockForUpdate()
            ->count();
    }

    public function remainingQuota(int $doctorId, CarbonInterface $date): ?int
    {
        $schedule = $this->effectiveSchedule($doctorId, $date);

        if (! $schedule || ! $schedule['available']) {
            return null;
        }

        return max(0, (int) $schedule['quota'] - $this->bookedCount($doctorId, $date));
    }
}
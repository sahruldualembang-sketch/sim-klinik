<?php

namespace App\Services;

use App\Models\MedicalRecord;
use App\Models\User;
use App\Models\Visit;
use Carbon\CarbonInterface;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MedicalRecordService
{
    public const FIELDS = [
        'subjective', 'objective', 'assessment', 'plan', 'diagnosis', 'icd10_code',
        'physical_exam', 'disease_history', 'notes', 'follow_up_date', 'status',
    ];

    /**
     * Simpan RME. Perubahan pada rekam medis yang sudah final wajib menyertakan
     * alasan dan disimpan sebagai revisi (adendum) tanpa menghapus jejak asli.
     */
    public function save(Visit $visit, array $data, User $user, ?string $reason = null): MedicalRecord
    {
        if ($visit->status === Visit::STATUS_BATAL) {
            throw ValidationException::withMessages([
                'status' => 'Kunjungan dibatalkan. Rekam medis tidak dapat disimpan.',
            ]);
        }

        return DB::transaction(function () use ($visit, $data, $user, $reason) {
            $record = MedicalRecord::query()
                ->where('visit_id', $visit->id)
                ->lockForUpdate()
                ->first();
            $payload = Arr::only($data, self::FIELDS);
            $payload['status'] = $payload['status'] ?? 'draft';

            if (! $record) {
                $record = MedicalRecord::query()->create($payload + [
                    'visit_id' => $visit->id,
                    'patient_id' => $visit->patient_id,
                    'doctor_id' => $user->doctor?->id ?? $visit->doctor_id,
                    'finalized_at' => $payload['status'] === 'final' ? now() : null,
                ]);
            } else {
                if ($record->status === 'final' && $payload['status'] !== 'final') {
                    throw ValidationException::withMessages([
                        'status' => 'Rekam medis yang sudah final tidak dapat dikembalikan ke draft.',
                    ]);
                }

                $changed = collect($payload)->contains(function ($value, $key) use ($record) {
                    $current = $record->{$key};
                    $currentNormalized = $current instanceof CarbonInterface ? $current->format('Y-m-d') : (string) $current;

                    return $currentNormalized !== (string) $value;
                });

                if ($changed && $record->status === 'final') {
                    if (! $reason || mb_strlen(trim($reason)) < 5) {
                        throw ValidationException::withMessages([
                            'reason' => 'Rekam medis sudah final. Alasan koreksi minimal 5 karakter wajib diisi.',
                        ]);
                    }

                    $record->revisions()->create([
                        'user_id' => $user->id,
                        'reason' => trim($reason),
                        'snapshot' => $record->only([...self::FIELDS, 'finalized_at', 'updated_at']),
                    ]);
                }

                $record->fill($payload);
                if ($payload['status'] === 'final' && ! $record->finalized_at) {
                    $record->finalized_at = now();
                }
                $record->save();
            }

            if (
                $payload['status'] === 'final'
                && in_array($visit->status, [Visit::STATUS_MENUNGGU, Visit::STATUS_DIPANGGIL, Visit::STATUS_PERAWAT], true)
            ) {
                $visit->forceFill(['status' => Visit::STATUS_DOKTER])->save();
            }

            return $record->refresh();
        });
    }
}
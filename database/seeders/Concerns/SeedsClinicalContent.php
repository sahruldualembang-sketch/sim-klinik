<?php

namespace Database\Seeders\Concerns;

use App\Models\Doctor;
use App\Models\MedicalRecord;
use App\Models\Prescription;
use App\Models\Service;
use App\Models\SupportingRequest;
use App\Models\User;
use App\Models\Visit;
use App\Models\VitalSign;
use App\Services\DocumentNumberService;
use Carbon\Carbon;

trait SeedsClinicalContent
{
    protected function complaintFor(string $polyCode): string
    {
        return match ($polyCode) {
            'GIG' => 'Gigi berlubang terasa nyeri saat mengunyah sejak 4 hari.',
            'ANK' => 'Demam dan batuk sejak 3 hari, nafsu makan menurun.',
            'PDA' => 'Nyeri ulu hati, mual, dan perut terasa kembung sejak seminggu.',
            default => 'Demam, batuk berdahak, dan tenggorokan terasa tidak nyaman.',
        };
    }

    protected function createVitals(Visit $visit, User $nurse, string $polyCode, int $seed): VitalSign
    {
        $systolic = 110 + ($seed % 6) * 5;
        $diastolic = 70 + ($seed % 4) * 4;
        $temperature = 36.2 + (($seed % 5) * 0.4);
        $pulse = 72 + ($seed % 8) * 3;
        $respiration = 16 + ($seed % 4);
        $weight = 48 + ($seed % 12) * 3.5;
        $height = 150 + ($seed % 8) * 4;
        $bmi = round($weight / (($height / 100) ** 2), 1);

        return VitalSign::query()->create([
            'visit_id' => $visit->id,
            'nurse_id' => $nurse->id,
            'systolic' => $systolic,
            'diastolic' => $diastolic,
            'temperature' => round($temperature, 1),
            'pulse' => $pulse,
            'respiration' => $respiration,
            'weight' => $weight,
            'height' => $height,
            'bmi' => $bmi,
            'chief_complaint' => $this->complaintFor($polyCode),
            'nursing_notes' => 'Pasien tampak kooperatif. Keluhan utama sudah dicatat, tanda vital dalam pemantauan.',
            'recorded_at' => ($visit->check_in_at ?? Carbon::now())->copy()->addMinutes(12),
        ]);
    }

    protected function createMedicalRecord(Visit $visit, string $polyCode, int $seed, ?int $doctorId, bool $final = true): ?MedicalRecord
    {
        if ($visit->medicalRecord()->exists()) {
            return $visit->medicalRecord;
        }

        $content = match ($polyCode) {
            'GIG' => [
                'subjective' => 'Pasien mengeluh nyeri pada gigi molar kanan bawah saat mengunyah. Nyeri berdenyut dan sempat terbangun malam hari.',
                'objective' => 'Terdapat karies profunda pada gigi 46, perkusi nyeri, gusi sekitar tampak hiperemis ringan.',
                'assessment' => 'Karies dentis dengan pulpitis reversibel pada gigi 46.',
                'plan' => 'Pembersihan karang gigi, penambalan komposit, dan analgesik bila perlu. Kontrol 1 minggu.',
                'diagnosis' => 'Karies dentis',
                'icd10_code' => 'K02.9',
            ],
            'ANK' => [
                'subjective' => 'Ibu pasien menyampaikan anak demam sejak 3 hari, batuk, pilek, dan sulit makan. Tidak ada riwayat kejang.',
                'objective' => 'Suhu 38,1°C, faring hiperemis, tonsil T1-T1, tidak ada sesak. Berat badan sesuai usia.',
                'assessment' => 'Faringitis akut viral, kecurigaan ISPA atas.',
                'plan' => 'Terapi simtomatik, hidrasi adekuat, nebulizer bila perlu. Edukasi tanda bahaya dan kontrol 3 hari.',
                'diagnosis' => 'Faringitis akut',
                'icd10_code' => 'J02.9',
            ],
            'PDA' => [
                'subjective' => 'Pasien mengeluh nyeri ulu hati, mual, dan kembung sejak seminggu. Riwayat makan tidak teratur dan sering minum kopi.',
                'objective' => 'Tekanan darah 138/86 mmHg, nyeri tekan epigastrium, bising usus normal, tidak ada tanda perdarahan.',
                'assessment' => 'Dispepsia fungsional dengan kecurigaan gastritis. Hipertensi derajat 1 belum terkontrol.',
                'plan' => 'Diet rendah lemak, hindari kafein, PPI 14 hari, cek profil lipid dan gula darah. Kontrol 1 minggu.',
                'diagnosis' => 'Dispepsia',
                'icd10_code' => 'K30',
            ],
            default => [
                'subjective' => 'Pasien mengeluh demam sejak 3 hari, batuk berdahak, pilek, dan nyeri tenggorokan. Tidak ada riwayat perjalanan jauh.',
                'objective' => 'Suhu 37,8°C, faring hiperemis, paru vesikuler tanpa ronki, tanda vital stabil.',
                'assessment' => 'Infeksi saluran pernapasan akut bagian atas, viral.',
                'plan' => 'Istirahat cukup, hidrasi, antipiretik, dan vitamin. Edukasi etika batuk. Kontrol bila keluhan memberat.',
                'diagnosis' => 'Infeksi saluran napas atas (ISPA)',
                'icd10_code' => 'J06.9',
            ],
        };

        $record = MedicalRecord::query()->create([
            'visit_id' => $visit->id,
            'patient_id' => $visit->patient_id,
            'doctor_id' => $doctorId,
            'subjective' => $content['subjective'],
            'objective' => $content['objective'],
            'assessment' => $content['assessment'],
            'plan' => $content['plan'],
            'diagnosis' => $content['diagnosis'],
            'icd10_code' => $content['icd10_code'],
            'physical_exam' => $content['objective'],
            'disease_history' => $seed % 3 === 0 ? 'Riwayat hipertensi dalam keluarga. Tidak ada riwayat alergi obat.' : 'Tidak ada riwayat penyakit kronis yang bermakna.',
            'notes' => 'Pasien diberikan penjelasan mengenai diagnosis dan rencana terapi.',
            'follow_up_date' => $polyCode === 'PDA' ? Carbon::parse($visit->visit_date)->addDays(7)->toDateString() : null,
            'status' => $final ? 'final' : 'draft',
            'finalized_at' => $final ? ($visit->check_in_at ?? Carbon::now())->copy()->addMinutes(35) : null,
        ]);

        return $record;
    }

    protected function createProcedure(Visit $visit, Service $service, User $nurse): void
    {
        $qty = 1;
        $visit->procedures()->create([
            'service_id' => $service->id,
            'performed_by' => $nurse->id,
            'qty' => $qty,
            'unit_price' => $service->price,
            'subtotal' => (float) $service->price * $qty,
            'notes' => 'Tindakan dilakukan sesuai instruksi dokter.',
        ]);
    }

    protected function createPrescription(Visit $visit, string $polyCode, string $status, DocumentNumberService $numbers, ?User $pharmacist = null): Prescription
    {
        $prescription = Prescription::query()->create([
            'no_resep' => $numbers->prescriptionNumber($visit->visit_date?->toDateString()),
            'visit_id' => $visit->id,
            'doctor_id' => $visit->doctor_id,
            'status' => $status,
            'notes' => 'Diminum setelah makan. Habiskan sesuai aturan pakai.',
            'dispensed_by' => $status === 'diserahkan' ? $pharmacist?->id : null,
            'dispensed_at' => $status === 'diserahkan' ? now() : null,
        ]);

        $items = match ($polyCode) {
            'GIG' => [
                ['Asam Mefenamat 500 mg', '3 x 1 tablet', 'Sesudah makan', 6, 'tablet'],
                ['Amoxicillin 500 mg', '3 x 1 kapsul', 'Sesudah makan, habiskan', 15, 'kapsul'],
            ],
            'ANK' => [
                ['Paracetamol Sirup 120 mg/5 ml', '3 x 1 sendok teh', 'Bila demam', 1, 'botol'],
                ['Zinc 20 mg', '1 x 1 tablet', 'Malam hari', 10, 'tablet'],
            ],
            'PDA' => [
                ['Omeprazole 20 mg', '2 x 1 kapsul', 'Sebelum makan', 14, 'kapsul'],
                ['Sucralfate Sirup', '3 x 1 sendok makan', 'Sebelum makan', 1, 'botol'],
            ],
            default => [
                ['Paracetamol 500 mg', '3 x 1 tablet', 'Bila demam / nyeri', 10, 'tablet'],
                ['Ambroxol 30 mg', '3 x 1 tablet', 'Sesudah makan', 10, 'tablet'],
                ['Vitamin C 500 mg', '1 x 1 tablet', 'Pagi hari', 10, 'tablet'],
            ],
        };

        foreach ($items as [$name, $dosage, $usage, $quantity, $unit]) {
            $prescription->items()->create([
                'medicine_name' => $name,
                'dosage' => $dosage,
                'usage_rule' => $usage,
                'quantity' => $quantity,
                'unit' => $unit,
                'notes' => null,
            ]);
        }

        return $prescription;
    }

    protected function createSupportingRequest(
        Visit $visit,
        string $status,
        string $polyCode,
        DocumentNumberService $numbers,
        ?User $verifier = null,
        int $seed = 0
    ): SupportingRequest {
        $type = $polyCode === 'GIG' ? 'radiologi' : (($seed % 4 === 0) ? 'radiologi' : 'lab');

        $examination = match (true) {
            $type === 'radiologi' && $polyCode === 'GIG' => 'Rontgen Panoramik Gigi',
            $type === 'radiologi' => 'Rontgen Thorax PA',
            $polyCode === 'PDA' => 'Profil Lipid',
            $polyCode === 'ANK' => 'Pemeriksaan Darah Lengkap',
            default => 'Pemeriksaan Darah Lengkap',
        };

        $result = in_array($status, ['selesai', 'terverifikasi'], true)
            ? "Hasil dalam batas normal. Tidak tampak kelainan bermakna pada pemeriksaan {$examination}."
            : null;

        return SupportingRequest::query()->create([
            'no_permintaan' => $numbers->supportingNumber($type, $visit->visit_date?->toDateString()),
            'visit_id' => $visit->id,
            'doctor_id' => $visit->doctor_id,
            'type' => $type,
            'examination_name' => $examination,
            'clinical_notes' => 'Evaluasi keluhan pasien dan pemantauan terapi.',
            'status' => $status,
            'result' => $result,
            'verified_by' => $status === 'terverifikasi' ? $verifier?->id : null,
            'verified_at' => $status === 'terverifikasi' ? now() : null,
        ]);
    }
}
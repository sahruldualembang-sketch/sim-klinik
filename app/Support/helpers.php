<?php

use App\Models\ClinicSetting;
use App\Support\SettingCache;
use Illuminate\Support\Carbon;

if (! function_exists('setting')) {
    /**
     * Ambil pengaturan klinik (single row) dengan cache per request.
     */
    function setting(?string $key = null, mixed $default = null): mixed
    {
        $settings = SettingCache::get();

        if ($key === null) {
            return $settings;
        }

        return $settings?->{$key} ?? $default;
    }
}

if (! function_exists('announce_text')) {
    /**
     * Rakit kalimat pengumuman antrean dari template yang bisa diubah
     * di halaman Pengaturan.
     *
     * Placeholder: {nomor}, {poli}, {dokter}
     * Placeholder yang datanya kosong akan dibersihkan agar kalimat tidak
     * menyisakan koma atau spasi ganda.
     */
    function announce_text(?string $code, ?string $poly = null, ?string $doctor = null): string
    {
        $template = setting('announce_template')
            ?: 'Nomor antrean {nomor}, silakan menuju {poli}.';

        // Nama dokter hanya dipakai bila diaktifkan di Pengaturan.
        if (! setting('announce_doctor')) {
            $doctor = null;
        }

        $replace = [
            '{nomor}' => (string) ($code ?? ''),
            '{poli}' => filled($poly) ? (string) $poly : 'loket pendaftaran',
            '{dokter}' => (string) ($doctor ?? ''),
        ];

        // Hanya {dokter} yang benar-benar opsional. {poli} selalu punya
        // fallback agar kalimat tidak menggantung ("silakan menuju.").
        $optional = ['{dokter}' => $doctor];

        foreach ($optional as $token => $value) {
            if (filled($value)) {
                continue;
            }

            $template = preg_replace('/\s*,\s*' . preg_quote($token, '/') . '/u', '', $template);
            $template = preg_replace('/' . preg_quote($token, '/') . '\s*,\s*/u', '', $template);
            $template = str_replace($token, '', $template);
        }

        $text = strtr($template, $replace);

        // Rapikan sisa tanda baca dan spasi.
        $text = preg_replace('/\s*,\s*(?=[,.])/u', '', $text);
        $text = preg_replace('/\s{2,}/u', ' ', $text);
        $text = preg_replace('/\s+([,.])/u', '$1', $text);

        return trim($text);
    }
}

if (! function_exists('rupiah')) {
    function rupiah(float|int|string|null $amount, bool $withPrefix = true): string
    {
        $value = number_format((float) ($amount ?? 0), 0, ',', '.');

        return $withPrefix ? 'Rp '.$value : $value;
    }
}

if (! function_exists('format_date_id')) {
    function format_date_id(?DateTimeInterface $date, string $format = 'j M Y'): string
    {
        if (! $date) {
            return '-';
        }

        return Carbon::instance($date)->locale('id')->translatedFormat($format);
    }
}

if (! function_exists('role_label')) {
    function role_label(?string $role): string
    {
        return match ($role) {
            'admin' => 'Administrator',
            'pendaftaran' => 'Pendaftaran',
            'perawat' => 'Perawat',
            'dokter' => 'Dokter',
            'kasir' => 'Kasir',
            'farmasi' => 'Petugas Farmasi',
            'pemilik' => 'Pemilik Klinik',
            default => 'Pengguna',
        };
    }
}

if (! function_exists('initials')) {
    function initials(?string $name): string
    {
        $words = preg_split('/\s+/', trim((string) $name));
        $first = mb_substr($words[0] ?? 'U', 0, 1);
        $second = mb_substr($words[1] ?? '', 0, 1);

        return strtoupper($first.$second);
    }
}
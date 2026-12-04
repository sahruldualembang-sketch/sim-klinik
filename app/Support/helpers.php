<?php

use App\Models\ClinicSetting;
use Illuminate\Support\Carbon;

if (! function_exists('setting')) {
    /**
     * Ambil pengaturan klinik (single row) dengan cache per request.
     */
    function setting(?string $key = null, mixed $default = null): mixed
    {
        static $settings = false;

        if ($settings === false) {
            try {
                $settings = ClinicSetting::query()->first();
            } catch (Throwable) {
                $settings = null;
            }
        }

        if ($key === null) {
            return $settings;
        }

        return $settings?->{$key} ?? $default;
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
<?php

namespace App\Support;

use App\Models\ClinicSetting;

/**
 * Cache pengaturan klinik per request.
 *
 * Dipisahkan dari helper supaya bisa di-reset setelah pengaturan disimpan.
 * Tanpa reset, halaman yang menyimpan lalu membaca ulang dalam request yang
 * sama masih memakai nilai lama.
 */
final class SettingCache
{
    public static bool $loaded = false;

    public static ?ClinicSetting $row = null;

    public static function get(): ?ClinicSetting
    {
        if (! self::$loaded) {
            try {
                self::$row = ClinicSetting::query()->first();
            } catch (\Throwable) {
                self::$row = null;
            }

            self::$loaded = true;
        }

        return self::$row;
    }

    public static function forget(): void
    {
        self::$loaded = false;
        self::$row = null;
    }
}

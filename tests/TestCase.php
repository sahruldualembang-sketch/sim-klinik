<?php

namespace Tests;

use App\Support\SettingCache;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // SettingCache menyimpan baris clinic_settings di properti statis.
        // Tanpa reset, nilai dari tes sebelumnya (mis. suara dinonaktifkan)
        // masih terbaca di tes berikutnya dan membuat hasil tes bergantung
        // pada urutan.
        SettingCache::forget();
    }
}

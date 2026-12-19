<?php

namespace Tests\Feature;

use Database\Seeders\ClinicSeeder;
use Database\Seeders\RolePermissionSeeder;
use Tests\TestCase;
use ZipArchive;

/**
 * Tes perintah `backup:run` (Gelombang 1, W-3).
 *
 * Pengujian memakai file SQLite sementara (bukan :memory:) supaya perintah
 * backup membaca database yang sama dengan migrasi tes. File dibuat per
 * tes lewat createApplication; migrasi dijalankan manual (tanpa trait
 * RefreshDatabase) agar tiap tes mulai dari database kosong yang bersih.
 */
class BackupCommandTest extends TestCase
{
    protected string $tmpDir;

    public function createApplication()
    {
        $this->tmpDir = sys_get_temp_dir().'/simklinik-backup-test-'.uniqid();
        mkdir($this->tmpDir, 0777, true);

        $app = parent::createApplication();
        $app['config']->set('database.connections.sqlite.database', $this->tmpDir.'/test.sqlite');

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate:fresh');
        $this->seed([RolePermissionSeeder::class, ClinicSeeder::class]);
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        if (isset($this->tmpDir)) {
            $this->removeDirectory($this->tmpDir);
        }
    }

    public function test_backup_membuat_zip_dan_restore_berisi_data_yang_sama(): void
    {
        $outDir = $this->tmpDir.'/backups';

        $this->artisan('backup:run', ['--path' => $outDir])->assertExitCode(0);

        $zips = glob($outDir.'/backup-*.zip') ?: [];
        $this->assertCount(1, $zips);

        // Restore: ekstrak arsip ke folder lain, buka database hasil restore.
        $extractDir = $this->tmpDir.'/restore';
        mkdir($extractDir, 0777, true);

        $zip = new ZipArchive();
        $this->assertTrue($zip->open($zips[0]));
        $zip->extractTo($extractDir);
        $zip->close();

        $restoredDb = $extractDir.'/database.sqlite';
        $this->assertFileExists($restoredDb);

        $pdo = new \PDO('sqlite:'.$restoredDb);
        $users = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
        $tables = (int) $pdo->query("SELECT COUNT(*) FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'")->fetchColumn();

        // ClinicSeeder membuat 12 pengguna demo; database hasil restore
        // harus memuat seluruh tabel aplikasi.
        $this->assertSame(12, $users);
        $this->assertGreaterThan(10, $tables);
    }

    public function test_retensi_menghapus_arsip_lama(): void
    {
        $outDir = $this->tmpDir.'/backups';
        mkdir($outDir, 0777, true);

        // Tiga arsip lama (dummy).
        foreach (['2026-01-01_000000', '2026-01-02_000000', '2026-01-03_000000'] as $stamp) {
            $zip = new ZipArchive();
            $zip->open($outDir."/backup-{$stamp}.zip", ZipArchive::CREATE | ZipArchive::OVERWRITE);
            $zip->addFromString('dummy.txt', 'lama');
            $zip->close();
        }

        $this->artisan('backup:run', ['--path' => $outDir, '--keep' => 2])->assertExitCode(0);

        // Tersisa: arsip baru + 1 arsip lama terbaru.
        $zips = glob($outDir.'/backup-*.zip') ?: [];
        $this->assertCount(2, $zips);
        $this->assertFileExists($outDir.'/backup-2026-01-03_000000.zip');
        $this->assertFileDoesNotExist($outDir.'/backup-2026-01-01_000000.zip');
    }

    protected function removeDirectory(string $dir): void
    {
        if (! is_dir($dir)) {
            return;
        }

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($iterator as $file) {
            /** @var \SplFileInfo $file */
            $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
        }

        rmdir($dir);
    }
}

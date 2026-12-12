<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Process;
use ZipArchive;

/**
 * Backup database + lampiran (storage/app/private) ke satu arsip ZIP.
 *
 * - SQLite: salin file database lewat `sqlite3 .backup` (aman saat aplikasi
 *   berjalan) atau salin file bila sqlite3 tidak tersedia.
 * - MySQL: `mysqldump --single-transaction --routines`; kredensial ditulis
 *   ke file my.cnf sementara (tidak tampil di daftar proses).
 * - Arsip disimpan di storage/app/backups/backup-YYYY-MM-DD_HHmmss.zip;
 *   arsip lama dihapus mengikuti retensi (--keep, default 7).
 *
 * Penjadwalan (lihat routes/console.php): setiap hari 02:00 WIB lewat
 * `php artisan schedule:run` dari cron server. Cara restore ada di
 * docs/BACKUP.md.
 */
class BackupRunCommand extends Command
{
    protected $signature = 'backup:run
        {--path= : Direktori tujuan arsip (default: storage/app/backups)}
        {--keep=7 : Jumlah arsip terbaru yang dipertahankan}';

    protected $description = 'Buat arsip backup database + lampiran (ZIP)';

    public function handle(): int
    {
        $outDir = $this->option('path') ?: storage_path('app/backups');
        if (! is_dir($outDir) && ! mkdir($outDir, 0700, true) && ! is_dir($outDir)) {
            $this->error("Tidak dapat membuat direktori {$outDir}.");

            return self::FAILURE;
        }

        $stamp = now()->format('Y-m-d_His');
        $tmpDir = sys_get_temp_dir().'/simklinik-backup-'.$stamp.'-'.bin2hex(random_bytes(8));
        if (! mkdir($tmpDir, 0700, true)) {
            $this->error('Tidak dapat membuat direktori sementara.');

            return self::FAILURE;
        }

        try {
            $dbFile = $this->dumpDatabase($tmpDir);
            if ($dbFile === null) {
                return self::FAILURE;
            }

            $zipName = "backup-{$stamp}.zip";
            $zipPath = rtrim($outDir, '/').'/'.$zipName;

            $zip = new ZipArchive();
            if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                $this->error("Tidak dapat membuat arsip {$zipPath}.");

                return self::FAILURE;
            }

            $zip->addFile($dbFile, basename($dbFile));

            $privateDir = storage_path('app/private');
            if (is_dir($privateDir)) {
                $this->addDirectoryToZip($zip, $privateDir, 'storage-private');
            }

            $zip->close();

            $this->pruneOldBackups($outDir, (int) $this->option('keep'));

            $size = filesize($zipPath);
            $this->info("Backup tersimpan: {$zipPath} (".number_format($size / 1024, 1).' KB).');

            return self::SUCCESS;
        } finally {
            $this->removeDirectory($tmpDir);
        }
    }

    /** Dump database ke file di direktori sementara; kembalikan path-nya. */
    protected function dumpDatabase(string $tmpDir): ?string
    {
        $connection = config('database.default');
        $config = config("database.connections.{$connection}");

        if ($connection === 'sqlite') {
            return $this->dumpSqlite($config['database'] ?? ':memory:', $tmpDir);
        }

        if ($connection === 'mysql') {
            return $this->dumpMysql($config, $tmpDir);
        }

        $this->error("Koneksi database '{$connection}' belum didukung perintah backup ini (didukung: sqlite, mysql).");

        return null;
    }

    protected function dumpSqlite(string $path, string $tmpDir): ?string
    {
        if ($path === ':memory:' || $path === '') {
            $this->error('Database SQLite in-memory tidak dapat di-backup. Pakai file database.');

            return null;
        }

        if (! is_file($path)) {
            $this->error("File database SQLite tidak ditemukan: {$path}.");

            return null;
        }

        $target = $tmpDir.'/database.sqlite';
        $sqlite3 = trim((string) shell_exec('command -v sqlite3'));

        if ($sqlite3 !== '') {
            // .backup membuat salinan yang konsisten walau aplikasi sedang jalan.
            $result = Process::run([$sqlite3, $path, ".backup '{$target}'"]);
            if ($result->successful() && is_file($target)) {
                return $target;
            }
            $this->warn('Perintah sqlite3 .backup gagal; memakai salinan file biasa.');
        }

        if (! copy($path, $target)) {
            $this->error('Gagal menyalin file database SQLite.');

            return null;
        }

        return $target;
    }

    protected function dumpMysql(array $config, string $tmpDir): ?string
    {
        $mysqldump = trim((string) shell_exec('command -v mysqldump'));
        if ($mysqldump === '') {
            $this->error('Perintah mysqldump tidak ditemukan di server ini.');

            return null;
        }

        $target = $tmpDir.'/database.sql';
        $cnf = $tmpDir.'/my.cnf';
        $user = addcslashes((string) ($config['username'] ?? ''), "\"\\");
        $password = addcslashes((string) ($config['password'] ?? ''), "\"\\");
        $cnfContent = "[client]\nhost=".($config['host'] ?? '127.0.0.1')."\nport=".($config['port'] ?? 3306)."\nuser=\"{$user}\"\npassword=\"{$password}\"\n";
        file_put_contents($cnf, $cnfContent);
        chmod($cnf, 0600);

        $result = Process::run([
            $mysqldump,
            '--defaults-extra-file='.$cnf,
            '--single-transaction',
            '--routines',
            '--no-tablespaces',
            '--result-file='.$target,
            $config['database'],
        ]);

        if (! $result->successful() || ! is_file($target) || filesize($target) === 0) {
            $this->error('mysqldump gagal: '.trim($result->errorOutput() ?: $result->output()));

            return null;
        }

        return $target;
    }

    protected function addDirectoryToZip(ZipArchive $zip, string $dir, string $prefix): void
    {
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            /** @var \SplFileInfo $file */
            if ($file->isFile()) {
                $zip->addFile($file->getPathname(), $prefix.'/'.$iterator->getSubPathName());
            }
        }
    }

    protected function pruneOldBackups(string $outDir, int $keep): void
    {
        if ($keep < 1) {
            return;
        }

        $files = glob(rtrim($outDir, '/').'/backup-*.zip') ?: [];
        rsort($files);

        foreach (array_slice($files, $keep) as $old) {
            @unlink($old);
        }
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

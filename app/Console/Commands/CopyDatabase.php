<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Menyalin data antar koneksi database, misalnya SQLite (lokal) ke MySQL (hosting).
 *
 * Yang disalin: seluruh tabel bisnis beserta ID dan timestamp aslinya.
 * Yang dilewati : tabel sementara/teknis (migrasi, session, cache, queue).
 *
 * Perintah ini MENGHAPUS data pada tabel tujuan sebelum menyalin. Selalu
 * jalankan pada database tujuan yang benar dan buat backup lebih dulu.
 */
class CopyDatabase extends Command
{
    protected $signature = 'db:copy
        {--from=sqlite : Nama koneksi sumber}
        {--to=mysql_target : Nama koneksi tujuan}
        {--skip=migrations,sessions,cache,cache_locks,jobs,job_batches,failed_jobs : Daftar tabel yang dilewati, pisahkan dengan koma}
        {--force : Jalankan tanpa konfirmasi interaktif}';

    protected $description = 'Salin data dari satu koneksi database ke koneksi lain (mis. SQLite ke MySQL)';

    public function handle(): int
    {
        $fromName = (string) $this->option('from');
        $toName = (string) $this->option('to');

        if ($fromName === $toName) {
            $this->error('Koneksi sumber dan tujuan tidak boleh sama.');

            return self::FAILURE;
        }

        $from = DB::connection($fromName);
        $to = DB::connection($toName);

        $skip = collect(explode(',', (string) $this->option('skip')))
            ->map(fn (string $table) => trim($table))
            ->filter()
            ->values()
            ->all();

        $sourceTables = collect(Schema::connection($fromName)->getTables())
            ->pluck('name')
            ->reject(fn (string $table) => in_array($table, $skip, true))
            ->reject(fn (string $table) => str_starts_with($table, 'sqlite_'))
            ->values()
            ->all();

        $missing = array_values(array_filter(
            $sourceTables,
            fn (string $table) => ! Schema::connection($toName)->hasTable($table)
        ));

        if ($missing !== []) {
            $this->error('Tabel berikut belum ada di koneksi tujuan: '.implode(', ', $missing));
            $this->line('Jalankan migrasi pada koneksi tujuan lebih dulu:');
            $this->line("  php artisan migrate --force --database={$toName}");

            return self::FAILURE;
        }

        $this->newLine();
        $this->components->twoColumnDetail('Sumber', sprintf('%s (%s)', $from->getDatabaseName(), $from->getDriverName()));
        $this->components->twoColumnDetail('Tujuan', sprintf('%s (%s)', $to->getDatabaseName(), $to->getDriverName()));
        $this->components->twoColumnDetail('Tabel', (string) count($sourceTables));
        $this->components->twoColumnDetail('Dilewati', $skip === [] ? '-' : implode(', ', $skip));
        $this->newLine();

        if (! $this->option('force')) {
            $this->warn('Seluruh data pada tabel tujuan akan DIHAPUS lalu diganti data dari sumber.');
            if (! $this->confirm('Lanjutkan?', false)) {
                $this->line('Dibatalkan.');

                return self::SUCCESS;
            }
        }

        $isMysqlTarget = $to->getDriverName() === 'mysql';

        if ($isMysqlTarget) {
            $to->statement('SET FOREIGN_KEY_CHECKS=0');
        }

        $failed = [];

        try {
            foreach ($sourceTables as $table) {
                $failed[] = $this->copyTable($from, $to, $fromName, $toName, $table) ? null : $table;
            }
        } finally {
            if ($isMysqlTarget) {
                $to->statement('SET FOREIGN_KEY_CHECKS=1');
            }
        }

        $failed = array_values(array_filter($failed));

        $this->newLine();

        if ($failed !== []) {
            $this->error('Gagal menyalin tabel: '.implode(', ', $failed));

            return self::FAILURE;
        }

        $this->info('Selesai. Seluruh tabel berhasil disalin dan jumlah baris cocok.');

        return self::SUCCESS;
    }

    private function copyTable($from, $to, string $fromName, string $toName, string $table): bool
    {
        $sourceCount = $from->table($table)->count();

        try {
            $to->transaction(function () use ($from, $to, $table) {
                $to->table($table)->delete();

                $from->table($table)
                    ->orderByRaw('1')
                    ->chunk(500, function ($rows) use ($to, $table) {
                        $records = $rows->map(fn ($row) => (array) $row)->all();
                        if ($records !== []) {
                            $to->table($table)->insert($records);
                        }
                    });
            });

            $targetCount = $to->table($table)->count();

            if ($targetCount !== $sourceCount) {
                $this->components->twoColumnDetail($table, sprintf('<fg=red>%d → %d (tidak cocok)</>', $sourceCount, $targetCount));

                return false;
            }

            $this->components->twoColumnDetail($table, sprintf('%d baris', $targetCount));

            return true;
        } catch (Throwable $e) {
            $this->components->twoColumnDetail($table, '<fg=red>gagal</>');
            $this->line('  '.$e->getMessage());

            return false;
        }
    }
}
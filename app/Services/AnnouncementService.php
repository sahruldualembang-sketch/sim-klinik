<?php

namespace App\Services;

use App\Models\Visit;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;

/**
 * Pengumuman antrean lewat speaker perangkat ini, bukan lewat browser TV.
 *
 * Kenapa dipindah ke server:
 * - Browser memblokir audio tanpa interaksi pengguna (autoplay policy).
 *   Layar TV tidak pernah diklik siapa pun, jadi suara tidak akan pernah
 *   berbunyi — dan itu tidak bisa diakali dari kode.
 * - Pemutaran di server membuat suara berbunyi seketika saat tombol
 *   ditekan, tanpa menunggu layar TV melakukan polling.
 *
 * Suara keluar ke sink audio yang aktif: HDMI TV bila TV tersambung,
 * kalau tidak speaker bawaan komputer.
 */
class AnnouncementService
{
    /**
     * Apakah pengumuman otomatis diizinkan (sakelar di Pengaturan).
     */
    public function soundEnabled(): bool
    {
        return (bool) setting('announce_sound_enabled', true);
    }

    /**
     * Umumkan satu kunjungan. Menghormati sakelar aktif/nonaktif.
     */
    public function announceVisit(Visit $visit): bool
    {
        if (! $this->soundEnabled()) {
            return false;
        }

        return $this->speak(announce_text(
            $visit->queue_code,
            $visit->polyclinic?->name,
            $visit->doctor?->user?->name,
        ));
    }

    /**
     * Kalimat yang dipakai tombol "Uji Suara" di Pengaturan.
     */
    public function testText(): string
    {
        return setting('announce_test_text')
            ?: 'Uji suara pengumuman antrean. Nomor antrean B 0 0 3, silakan menuju Poli Gigi.';
    }

    /**
     * Putar teks apa adanya, tanpa melihat sakelar aktif/nonaktif.
     *
     * Dipakai tombol uji: menekan tombol uji adalah permintaan eksplisit
     * agar suara berbunyi, jadi tidak boleh ditelan sakelar.
     */
    public function speak(string $text): bool
    {
        $text = trim($text);

        if ($text === '') {
            return false;
        }

        // Periksa dulu apakah mesin suara benar-benar ada. Pemutaran berjalan
        // sebagai proses terpisah, jadi tanpa pemeriksaan ini kegagalan
        // sintesis tidak pernah terlihat dan speak() selalu melapor berhasil.
        $readiness = $this->readiness();

        if (! $readiness['ready']) {
            Log::warning('Pengumuman tidak diputar: '.$readiness['reason']);

            return false;
        }

        try {
            return $this->run($text);
        } catch (\Throwable $e) {
            Log::warning('Gagal memutar pengumuman antrean: '.$e->getMessage());

            return false;
        }
    }

    /**
     * Apakah mesin suara siap dipakai di perangkat ini?
     *
     * Memeriksa mesin Piper, model suara Bahasa Indonesia, pemutar audio,
     * dan perangkat keluaran yang aktif. Hasilnya dipakai speak() supaya
     * halaman Pengaturan tidak mengklaim "diputar" saat tidak ada suara.
     *
     * @return array{ready: bool, reason: ?string}
     */
    public function readiness(): array
    {
        $script = config('services.announce.binary') ?: base_path('scripts/announce-queue.sh');

        if (! is_file($script)) {
            return ['ready' => false, 'reason' => 'Skrip pengumuman tidak ditemukan: '.$script];
        }

        try {
            $result = Process::timeout(5)
                ->env($this->environment())
                ->run(['bash', $script, '--check']);

            if ($result->successful()) {
                return ['ready' => true, 'reason' => null];
            }

            $reason = trim($result->output().$result->errorOutput());

            return [
                'ready' => false,
                'reason' => $reason !== '' ? $reason : 'Mesin suara pengumuman tidak siap.',
            ];
        } catch (\Throwable $e) {
            return ['ready' => false, 'reason' => 'Gagal memeriksa mesin suara: '.$e->getMessage()];
        }
    }

    /**
     * Seperti speak(), tetapi menolak kalimat yang sama bila baru saja
     * diputar. Hanya dipakai tombol "Uji Suara", karena tombol itu paling
     * mudah terklik dua kali.
     */
    public function speakOnce(string $text, int $seconds = 3): bool
    {
        $text = trim($text);

        if ($text === '') {
            return false;
        }

        // Periksa kesiapan lebih dulu: kalau mesin suara belum ada, jangan
        // pasang penjaga, supaya tombol bisa dicoba lagi setelah dipasang.
        $readiness = $this->readiness();

        if (! $readiness['ready']) {
            Log::warning('Pengumuman tidak diputar: '.$readiness['reason']);

            return false;
        }

        $guard = 'announce-once:'.sha1($text);

        if (Cache::has($guard)) {
            return false;
        }

        Cache::put($guard, true, now()->addSeconds($seconds));

        try {
            return $this->run($text);
        } catch (\Throwable $e) {
            Log::warning('Gagal memutar pengumuman antrean: '.$e->getMessage());

            return false;
        }
    }

    /**
     * Nama perangkat keluaran yang akan dipakai pengumuman, untuk
     * ditampilkan di Pengaturan. Null bila tidak bisa dideteksi.
     *
     * Memakai skrip yang sama dengan pemutaran, supaya yang ditampilkan
     * benar-benar perangkat yang dipakai (HDMI didahulukan).
     */
    public function outputDevice(): ?string
    {
        $script = config('services.announce.binary') ?: base_path('scripts/announce-queue.sh');

        if (! is_file($script)) {
            return null;
        }

        try {
            $result = Process::timeout(5)
                ->env($this->environment())
                ->run(['bash', $script, '--device-label']);

            if (! $result->successful()) {
                return null;
            }

            $label = trim($result->output());

            return $label === '' ? null : $label;
        } catch (\Throwable) {
            // Deteksi perangkat bersifat opsional; jangan gagalkan halaman.
        }

        return null;
    }

    /**
     * Jalankan skrip pemutar TERPISAH dari request HTTP.
     *
     * Harus benar-benar terpisah: sintesis Piper butuh ~0,5 detik dan
     * pemutaran beberapa detik. Kalau ditunggu di dalam request, halaman
     * terasa menggantung dan operator mengira tombolnya tidak bekerja.
     */
    protected function run(string $text): bool
    {
        $script = config('services.announce.binary') ?: base_path('scripts/announce-queue.sh');

        if (! is_file($script)) {
            Log::warning('Skrip pengumuman tidak ditemukan: '.$script);

            return false;
        }

        // setsid + nohup: proses tetap hidup setelah request selesai.
        // Tanpa ini, PHP bisa mematikan proses anak saat request berakhir.
        // Tanda "&" membuat perintah kembali seketika, sehingga respons HTTP
        // tidak menunggu audio selesai.
        //
        // setsid hanya ada di Linux. Di macOS/Windows perintahnya diganti
        // nohup saja; tanpa setsid proses anak tetap berjalan, hanya
        // penghentian pengumuman sebelumnya memakai jalur cadangan.
        $detach = PHP_OS_FAMILY === 'Linux' ? 'setsid nohup' : 'nohup';

        $command = sprintf(
            '%s bash %s %s >/dev/null 2>&1 </dev/null &',
            $detach,
            escapeshellarg($script),
            escapeshellarg($text),
        );

        return Process::timeout(10)
            ->env($this->environment())
            ->run($command)
            ->successful();
    }

    /**
     * Variabel lingkungan minimal agar pw-play/wpctl bisa bicara dengan
     * PipeWire milik sesi desktop pengguna.
     */
    protected function environment(): array
    {
        $uid = function_exists('posix_getuid') ? posix_getuid() : (int) getmyuid();

        // PATH harus memuat lokasi Homebrew (/opt/homebrew/bin, /usr/local/bin)
        // karena afplay di macOS dan pw-play di Linux bisa berada di sana.
        // Tanpa ini, server yang dijalankan dari GUI tidak menemukan pemutar.
        $path = getenv('PATH') ?: '/usr/local/bin:/usr/bin:/bin:/usr/sbin:/sbin';

        return [
            'XDG_RUNTIME_DIR' => getenv('XDG_RUNTIME_DIR') ?: '/run/user/'.$uid,
            'PATH' => $path.':/opt/homebrew/bin:/opt/homebrew/sbin',
            'HOME' => (string) (getenv('HOME') ?: '/root'),
            'TMPDIR' => (string) (getenv('TMPDIR') ?: sys_get_temp_dir()),
        ];
    }
}

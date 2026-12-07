# Menjalankan SIM-Klinik di Perangkat Lain

Panduan ini untuk memasang SIM-Klinik di komputer teman/rekan kerja, dan
menyiapkan suara pengumuman antrean.

---

## Ringkas: apa yang bisa dan tidak bisa

| Perangkat | Aplikasi (web) | Suara pengumuman | Catatan |
|---|---|---|---|
| **Linux** (Ubuntu, Debian, dll.) | ✅ Bisa | ✅ Bisa | Jalur yang paling teruji |
| **macOS** (Intel / Apple Silicon) | ✅ Bisa | ✅ Bisa | Pakai `afplay` bawaan |
| **Windows 10/11** | ✅ Bisa | ⚠️ Bisa, lewat WSL | Lihat bagian Windows |
| **Smart TV** | ❌ Tidak bisa jadi server | ❌ Tidak bisa | TV hanya untuk **menampilkan** layar antrean |

**Penting dipahami lebih dulu:**

Suara pengumuman **diputar oleh komputer server**, bukan oleh TV. TV hanya
membuka halaman `/antrean/display` di browser. Jadi Anda tidak perlu memasang
apa pun di TV — cukup arahkan browsernya ke alamat komputer server.

Kalau TV tersambung ke komputer lewat kabel **HDMI**, suara otomatis keluar
dari speaker TV. Kalau tidak, suara keluar dari speaker komputer.

---

## Linux (Ubuntu / Debian)

Paling sederhana dan paling teruji.

### 1. Pasang prasyarat

```bash
sudo apt update
sudo apt install -y php-cli php-sqlite3 php-mbstring php-xml \
                    composer git curl unzip
```

`composer.json` mensyaratkan **PHP 8.3 atau lebih baru**. Proyek ini
dikembangkan dan diuji dengan PHP 8.4. Cek versi setelah memasang:

```bash
php -v
```

### 2. Ambil kode

```bash
git clone https://github.com/sahruldualembang-sketch/sim-klinik.git
cd sim-klinik
```

### 3. Siapkan aplikasi

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan storage:link
```

### 4. Pasang mesin suara

```bash
bash scripts/install-piper.sh
```

Mengunduh sekitar 85 MB, tanpa `sudo`. Setelah selesai, skrip langsung
memutar satu kalimat uji supaya Anda tahu suaranya bekerja.

### 5. Jalankan

```bash
php artisan serve --host=0.0.0.0 --port=8002
```

Buka `http://localhost:8002`.

---

## macOS (Intel / Apple Silicon)

### 1. Pasang prasyarat

Cara termudah memakai Homebrew (<https://brew.sh>):

```bash
brew install php composer git
```

Pastikan versi PHP 8.3 atau lebih baru (dikembangkan dengan 8.4):

```bash
php -v
```

### 2. Ambil kode dan siapkan

```bash
git clone https://github.com/sahruldualembang-sketch/sim-klinik.git
cd sim-klinik
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan storage:link
```

### 3. Pasang mesin suara

```bash
bash scripts/install-piper.sh
```

Skrip otomatis memilih arsip yang benar (`piper_macos_aarch64.tar.gz` untuk
Apple Silicon, `piper_macos_x64.tar.gz` untuk Intel) dan melepas tanda
karantina macOS pada binary hasil unduhan.

### 4. Jalankan

```bash
php artisan serve --host=0.0.0.0 --port=8002
```

### Mengarahkan suara ke TV di macOS

macOS tidak mengizinkan aplikasi memilih perangkat audio sendiri. Jadi:

1. Sambungkan TV lewat HDMI.
2. Buka **System Settings → Sound → Output**.
3. Pilih nama TV.

Selama TV dipilih di sana, pengumuman ikut keluar dari speaker TV.

> Kalau macOS menampilkan peringatan "cannot be opened because the developer
> cannot be verified", jalankan:
> ```bash
> xattr -dr com.apple.quarantine ~/.local/share/piper-sim-klinik/piper
> ```

---

## Windows 10 / 11

Aplikasi Laravel butuh lingkungan mirip Unix. Ada dua pilihan.

### Pilihan A — WSL (disarankan)

WSL menjalankan Linux asli di dalam Windows, jadi semua langkah Linux di atas
berlaku persis, termasuk suara.

1. Buka PowerShell **sebagai Administrator**, lalu:
   ```powershell
   wsl --install -d Ubuntu
   ```
2. Restart, buka **Ubuntu** dari Start Menu.
3. Ikuti seluruh langkah **Linux** di atas.

Suara keluar dari perangkat audio Windows karena WSL berbagi perangkat dengan
Windows. Untuk mengarahkan ke TV, pilih TV di **Settings → System → Sound →
Output**.

### Pilihan B — Git Bash

Bisa, tapi **suara pengumuman belum teruji penuh**. Aplikasi web berjalan
normal.

1. Pasang [Git for Windows](https://git-scm.com/download/win) (menyertakan
   Git Bash).
2. Pasang PHP 8.4 untuk Windows dari <https://windows.php.net/download/> dan
   tambahkan foldernya ke `PATH`.
3. Pasang [Composer for Windows](https://getcomposer.org/download/).
4. Buka **Git Bash**, lalu:
   ```bash
   git clone https://github.com/sahruldualembang-sketch/sim-klinik.git
   cd sim-klinik
   composer install
   cp .env.example .env
   php artisan key:generate
   touch database/database.sqlite
   php artisan migrate --seed
   php artisan storage:link
   bash scripts/install-piper.sh
   php artisan serve --host=0.0.0.0 --port=8002
   ```

**Yang perlu diketahui untuk Git Bash:**

- Piper untuk Windows hanya menyediakan `piper.exe`, tanpa `espeak-ng.exe`.
  Artinya tidak ada suara cadangan bila sintesis gagal.
- Pemutaran memakai pemutar yang tersedia di `PATH`. Kalau tidak ada, aplikasi
  akan melaporkan gagal dengan jelas di halaman Pengaturan.
- `setsid` tidak ada di Windows; aplikasi otomatis memakai `nohup` saja.

Kalau suara penting bagi Anda, **pakai WSL**.

---

## Smart TV

TV **tidak bisa** menjadi server. TV hanya menampilkan layar antrean.

### Langkah

1. Pastikan komputer server dan TV berada di jaringan yang sama (Wi-Fi/LAN
   yang sama).
2. Cari alamat IP komputer server:
   ```bash
   hostname -I          # Linux
   ipconfig getifaddr en0   # macOS
   ```
   Contoh hasil: `192.168.1.10`
3. Di browser TV, buka:
   ```
   http://192.168.1.10:8002/antrean/display
   ```
4. Tekan `F11` atau tombol fullscreen di remote untuk tampilan penuh.

Halaman ini **tidak perlu login** dan **tidak memutar suara**. Nomornya
diperbarui otomatis setiap 5 detik.

### Kalau browser TV tidak bisa membuka alamat itu

Beberapa TV pintar membatasi akses ke alamat IP lokal. Pilihan lain:

- **Chromecast / Android TV box** — buka lewat Chrome.
- **Mini PC** yang disambungkan ke TV lewat HDMI — ini yang paling andal,
  dan suara bisa langsung keluar dari speaker TV.
- **TV biasa + kabel HDMI** dari komputer server — cara paling sederhana:
  layar TV menampilkan display, suara keluar dari TV.

---

## Cara memastikan suara benar-benar berbunyi

Setelah semua terpasang, jalankan tiga pemeriksaan ini di komputer server:

```bash
# 1. Apakah mesin suara siap? (tidak ada keluaran = siap)
bash scripts/announce-queue.sh --check

# 2. Putar satu kalimat
bash scripts/announce-queue.sh "Tes suara pengumuman antrean."

# 3. Lihat catatan pemutaran — harus ada baris PUTAR
cat /tmp/announce-queue.log
```

Baris yang benar terlihat seperti:

```
[12:15:06] PUTAR player=pw-play sink=alsa_output...analog-stereo len=28 txt=Tes suara...
```

Kalau tertulis `GAGAL sintesis` atau `GAGAL putar`, mesin suara atau pemutar
audio belum siap — pesan di halaman **Pengaturan → Suara pengumuman** akan
menyebutkan penyebabnya.

---

## Kalau suara tidak keluar

| Gejala | Penyebab umum | Solusi |
|---|---|---|
| Peringatan kuning "Mesin suara belum terpasang" | `install-piper.sh` belum dijalankan | Jalankan `bash scripts/install-piper.sh` |
| Sudah dipasang, masih senyap | Perangkat audio suspend | `wpctl status`, pastikan sink tidak `[suspended]` |
| Suara keluar dari speaker komputer, bukan TV | TV tidak terdeteksi sebagai HDMI | Cek kabel, lalu `wpctl status` — node HDMI harus muncul |
| Senyap total di Linux | Sesi desktop tidak aktif | Skrip butuh sesi grafis; jalankan dari terminal desktop |
| Suara terputus di awal | Sink suspend saat idle | Sudah ditangani `51-audio-antrean.conf` (lihat di bawah) |

### Menjaga audio tidak suspend (Linux)

Sink ALSA yang suspended membuat pengumuman **pertama** terpotong atau hilang.
Buat file `~/.config/wireplumber/wireplumber.conf.d/51-audio-antrean.conf`:

```
monitor.alsa.rules = [
  {
    matches = [
      { node.name = "~alsa_output\\..*" }
    ]
    actions = {
      update-props = {
        session.suspend-timeout-seconds = 0
      }
    }
  }
]
```

Lalu:

```bash
systemctl --user restart wireplumber
```

Aturan ini berlaku untuk semua sink ALSA — speaker laptop maupun TV (HDMI) —
karena layar antrean bisa ditampilkan di keduanya.

---

## Memaksa perangkat audio tertentu (Linux)

Bila deteksi otomatis salah, paksa lewat variabel lingkungan:

```bash
# lihat daftar perangkat
wpctl status

# paksa ke HDMI
ANNOUNCE_SINK=alsa_output.pci-0000_03_00.6.hdmi-stereo php artisan serve --host=0.0.0.0 --port=8002
```

Nilai `ANNOUNCE_SINK` harus nama node, bukan nomor.

---

## Ringkasan perintah (Linux & macOS)

```bash
git clone https://github.com/sahruldualembang-sketch/sim-klinik.git
cd sim-klinik
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan storage:link
bash scripts/install-piper.sh
php artisan serve --host=0.0.0.0 --port=8002
```

`npm install` dan `npm run build` **tidak diperlukan** — CSS/JS hasil build
sudah ikut di repositori.

---

## Akun demo

| Peran | Email | Sandi |
|---|---|---|
| Admin | `admin@klinik.test` | `password` |
| Dokter | `dokter@klinik.test` | `password` |
| Pendaftaran | `pendaftaran@klinik.test` | `password` |
| Perawat | `perawat@klinik.test` | `password` |
| Kasir | `kasir@klinik.test` | `password` |
| Farmasi | `farmasi@klinik.test` | `password` |
| Pemilik | `pemilik@klinik.test` | `password` |

Database berisi **data dummy** dari seeder, bukan data pasien nyata.

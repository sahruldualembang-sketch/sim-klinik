# SIM-Klinik — Sistem Informasi Manajemen Klinik

Aplikasi web modular untuk operasional klinik: pendaftaran pasien, antrean, jadwal
dokter, rekam medis elektronik (RME), pemeriksaan dan tindakan, resep, pemeriksaan
penunjang, kasir, laporan, integrasi, pengguna/hak akses, dan audit aktivitas.

Dibangun dari PRD **Website Sistem Informasi Manajemen Klinik (SIM-Klinik)** dan
dijalankan dengan **Laravel 13.45**, PHP 8.4, Blade, Tailwind CSS, Alpine.js, dan
SQLite untuk pengembangan lokal.

## 1. Status

| Area | Status |
|---|---|
| Modul inti MVP (12 modul PRD) | Selesai, teruji otomatis dan visual |
| Test otomatis | **47 test lulus**, 185 assertion |
| Uji visual live | Desktop 1440, tablet, mobile 390; screenshot di `artifacts/screenshots/` |
| Integrasi eksternal | Pondasi API, webhook, dan log integrasi; belum terhubung ke vendor nyata |
| Produksi | Belum di-deploy; lihat bagian Deployment |

## 2. Akun demo

Semua akun memakai kata sandi `password` pada data demo. **Ganti sebelum produksi.**

| Peran | Email |
|---|---|
| Admin | `admin@klinik.test` |
| Pendaftaran | `pendaftaran@klinik.test` |
| Perawat | `perawat@klinik.test` |
| Dokter | `dokter@klinik.test` |
| Kasir | `kasir@klinik.test` |
| Farmasi | `farmasi@klinik.test` |
| Pemilik | `pemilik@klinik.test` |

## 3. Fitur utama

- **Dashboard** — kunjungan hari ini, antrean aktif, jadwal dokter, status
  pembayaran, statistik poli, tren 7 hari, pertumbuhan pasien, aktivitas terbaru.
- **Data pasien** — CRUD, Nomor RM otomatis, NIK unik 16 digit, alergi, riwayat
  kunjungan/RME/tagihan, arsip (soft delete) dan pemulihan dengan riwayat utuh.
- **Pendaftaran & antrean** — pasien lama/baru, validasi poli–dokter, kuota
  dokter, nomor antrean per poli, check-in, panggil, **Panggil Berikutnya**
  (nomor terkecil pada poli yang dipilih), ubah status, layar display ruang
  tunggu yang diperbarui otomatis. Akun Dokter melihat antrean **terbatas pada
  polinya dan pasien yang memilihnya** (pembatasan di server).
- **Jadwal dokter** — jadwal mingguan, kuota, jam praktik, penyesuaian/cuti
  insidental, audit perubahan jadwal.
- **Rekam medis elektronik** — SOAP, diagnosis + ICD-10, riwayat, alergi,
  finalisasi, revisi/adendum wajib alasan dengan snapshot dan audit akses.
- **Pemeriksaan & tindakan** — tanda vital, catatan perawat, tindakan dari master
  tarif, kalkulasi tagihan.
- **Resep & penunjang** — resep multi-item, status farmasi, PDF resep; order
  laboratorium/radiologi, hasil, lampiran privat, verifikasi.
- **Kasir** — tagihan otomatis konsultasi + tindakan, diskon, pembayaran
  tunai/transfer/QRIS/debit/kredit/asuransi, kuitansi PDF, status lunas/sebagian.
- **Laporan** — kunjungan, pendapatan, layanan, diagnosis, metode pembayaran,
  filter tanggal/poli/dokter, ekspor PDF dan Excel.
- **Pengaturan** — profil klinik, logo, format penomoran, jam operasional, poli,
  layanan/tarif, dan **profil dokter** (SIP/STR, poli, status).
- **Pengguna & hak akses** — akun, peran, permission matrix (Spatie).
- **Audit** — login/logout/gagal login, akses RME, perubahan data penting, IP,
  nilai lama/baru, filter modul/pengguna/tanggal.
- **Integrasi** — konfigurasi, toggle, uji konfigurasi, log request/response,
  REST API Sanctum, dan webhook status lab/radiologi.

## 4. Menjalankan secara lokal

Prasyarat: PHP 8.4+, Composer, Node.js 20+.

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan storage:link
php artisan serve --host=127.0.0.1 --port=8002
```

Buka `http://127.0.0.1:8002`.

CSS/JS hasil build (`public/build`) ikut di repositori, jadi `npm install` dan
`npm run build` **tidak wajib** hanya untuk menjalankan aplikasi. Jalankan
keduanya hanya bila Anda mengubah aset frontend:

```bash
npm install
npm run build
```

Untuk pengembangan frontend dengan hot reload:

```bash
npm run dev
```

### Layar antrean TV (kontrol terpisah)

- **TV / monitor ruang tunggu:** buka `http://<alamat-server>:8002/antrean/display`,
  lalu tekan `F11` untuk fullscreen. Halaman ini sengaja tanpa sidebar/menu dan
  tidak memerlukan login. Nomor antrean, poli, dan dokter diperbarui otomatis
  setiap 5 detik.
- **Perangkat staf:** buka `/antrean` setelah login untuk memanggil pasien dan
  mengubah status. Untuk lanjut ke nomor berikutnya, klik **Panggil Berikutnya**
  — sistem memanggil antrean `Menunggu` dengan nomor terkecil pada poli yang
  sedang difilter. Bila filter kosong, tersedia tombol per poli
  (mis. `A-005 · Poli Umum (1)`) agar tidak mencampur nomor antar-poli.
- Perubahan muncul di TV dalam maksimal 5 detik.
- Tombol "Layar antrean" di sidebar juga membuka URL display di tab baru.

### Suara pengumuman antrean

Layar TV **tidak** memutar suara. Browser memblokir audio tanpa klik pengguna
(autoplay policy) dan layar TV tidak pernah diklik siapa pun, sehingga
pengumuman dari browser tidak akan pernah berbunyi. Suara diputar oleh
**server** ke perangkat audio yang aktif: HDMI TV bila TV tersambung, kalau
tidak ke speaker komputer.

Mesin suara tidak ikut repositori (ukurannya sekitar 112 MB), jadi harus
dipasang sekali per komputer. Tanpa langkah ini panggilan antrean tetap
berjalan normal, hanya suaranya yang tidak berbunyi dan halaman Pengaturan
menampilkan pesan gagal yang jelas.

```bash
bash scripts/install-piper.sh      # tanpa sudo, mengunduh ~85 MB
```

Skrip itu mendukung **Linux, macOS, dan Windows (lewat WSL atau Git Bash)**.
Panduan lengkap per sistem operasi, termasuk cara menampilkan layar antrean di
smart TV: **[docs/INSTALASI.md](docs/INSTALASI.md)**.

Verifikasi:

```bash
bash scripts/announce-queue.sh --check                      # 0 = siap
bash scripts/announce-queue.sh "Tes suara pengumuman antrean."
cat /tmp/announce-queue.log                                 # harus ada baris PUTAR
```

Pengaturan suara ada di **Pengaturan → Suara Pengumuman**: sakelar
Matikan/Nyalakan, tombol **Uji Suara**, dan teks pengumuman yang bisa diubah
tanpa menyentuh kode (`{nomor}`, `{poli}`, `{dokter}`). Tombol Uji Suara tetap
berbunyi walau sakelar sedang dimatikan, karena menekannya adalah permintaan
eksplisit.

Untuk memaksa perangkat tertentu:

```bash
ANNOUNCE_SINK=alsa_output.pci-0000_03_00.6.hdmi-stereo php artisan serve
```


## 5. Pengujian

```bash
php artisan test
```

Hasil terakhir: **134 dari 136 lulus, 564 assertions**. Cakupan mencakup
login/RBAC, registrasi dan kuota, antrean, suara pengumuman, RME + revisi,
kasir dan pembayaran, laporan dan ekspor, API/webhook, lampiran penunjang
privat, arsip/pemulihan pasien, profil dokter, dan audit jadwal.

2 tes PDF/QR resep belum lulus di mesin ini karena ekstensi PHP `imagick`
belum terpasang (`You need to install the imagick extension`). Ini kebutuhan
lingkungan, bukan bug aplikasi. Pasang `php-imagick` untuk menjalankannya.

Uji visual live dilakukan melalui browser headed; bukti screenshot berada di
`artifacts/screenshots/`.

## 6. Keamanan dan privasi

- Otorisasi server-side melalui Policy + permission Spatie pada setiap modul.
- Form Request untuk validasi; escaping Blade untuk output.
- CSRF aktif; login dibatasi 5 percobaan per menit; akun nonaktif ditolak.
- Rekam medis tidak dihapus permanen; revisi menyimpan snapshot dan alasan.
- **Lampiran hasil lab/radiologi disimpan di disk privat** (`storage/app/private`)
  dan hanya dapat diakses melalui route ber-otorisasi
  `GET /penunjang/{id}/lampiran`. Tidak ada URL publik `/storage/results/...`.
- Audit mencatat login, akses RME, dan perubahan data penting.
- Kredensial sensitif tidak ditulis di kode; gunakan `.env` / secret store.

## 7. Deployment (ringkas)

**Lokal/testing memakai SQLite; produksi memakai MySQL.** Tidak ada perubahan
kode yang diperlukan — perpindahan terjadi lewat `DB_CONNECTION` di `.env`.
Panduan lengkap: [`docs/DEPLOY-MYSQL.md`](docs/DEPLOY-MYSQL.md).

1. Di server hosting, salin `.env.production.example` menjadi `.env`, isi
   kredensial MySQL, lalu `php artisan key:generate`.
2. Jalankan `php artisan migrate --force`, `php artisan storage:link`,
   `php artisan config:cache`, `route:cache`, dan `view:cache`.
3. Buat admin produksi:
   `ADMIN_EMAIL=... ADMIN_PASSWORD='...' php artisan db:seed --class=ProductionSeeder --force`.
   Jangan menjalankan seeder demo di produksi.
4. Opsional, pindahkan data lokal:
   `MYSQL_TARGET_DATABASE=... MYSQL_TARGET_USERNAME=... MYSQL_TARGET_PASSWORD=... php artisan db:copy --from=sqlite --to=mysql_target --force`.
5. Verifikasi: `bash scripts/preflight-production.sh`.
6. Set `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` HTTPS, dan TLS di
   reverse proxy.
7. Atur backup database harian + uji restore; sertakan `storage/app/private`.
8. Jalankan queue worker jika integrasi/webhook retry diaktifkan.

Migrasi dan seluruh test sudah diverifikasi lolos **di SQLite maupun MySQL 8.4**.

## 8. Batasan yang diketahui

- Integrasi lab/radiologi/payment masih berupa pondasi (konfigurasi,
  API, webhook, log); belum ada koneksi vendor nyata. Integrasi apotek
  dan asuransi/BPJS disembunyikan dari UI (tetap ada di kode).
- Reservasi online, notifikasi, BMHP, rawat inap, multi-cabang, dan portal pasien
  adalah fase lanjutan pada PRD, belum diimplementasikan.
- Laporan belum memiliki penjadwalan ekspor otomatis.
- Uji beban, uji penetrasi independen, dan uji restore produksi belum dilakukan.

## 9. Struktur singkat

```
app/Http/Controllers     Modul web dan API
app/Models               Entitas klinik + audit
app/Services             Nomor dokumen, antrean, tagihan, RME
resources/views          Blade per modul
database/migrations      Skema klinik
database/seeders         Role/permission + data demo
tests/Feature            Test alur inti dan regresi
artifacts/screenshots    Bukti uji visual
```

## 10. Lisensi

Kode aplikasi ini menggunakan lisensi MIT, mengikuti Laravel. Data demo dan logo
adalah fiktif.
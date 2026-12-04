# Handoff Checkpoint — SIM-Klinik

Status saat checkpoint ini ditulis. Salin repo ini lalu lanjutkan dari sini.

## 1. Tujuan & konteks produk

Sistem Informasi Manajemen Klinik (SIM-Klinik) berbasis **Laravel 13.45 / PHP 8.4**.
Frontend Blade + Tailwind + Alpine. Lokal memakai **SQLite**; produksi disiapkan
**MySQL**. RBAC via Spatie. Audit log via spatie/laravel-activitylog.

PRD sumber: PRD Website Sistem Informasi Manajemen Klinik. 12 modul MVP sudah
lengkap (dashboard, pasien, pendaftaran & antrean, jadwal, RME, pemeriksaan &
tindakan, resep & penunjang, kasir, laporan, pengaturan, hak akses, audit).

## 2. Status verifikasi terkini (berbukti)

```
php artisan test  →  47 passed, 185 assertions  (SQLite :memory:)
scripts/test-on-mysql.sh → 47 passed, 185 assertions (MySQL 8.4)
```
Bila ingin memverifikasi MySQL lokal: `php artisan migrate --force` pada
koneksi `mysql`, atau `scripts/test-on-mysql.sh`. Konfigurasi produksi:
`.env.production.example`, panduan `docs/DEPLOY-MYSQL.md`. Lihat `README.md`.

Aplikasi lokal berjalan di `http://127.0.0.1:8002`
(`php artisan serve --host=127.0.0.1 --port=8002`, build `npm run build`).
Perlu `php artisan view:clear` setelah edit Blade bila view cache dibuat.

Akun demo (sandi `password`, hanya data sintetis lokal):
`admin@klinik.test`, `dokter@klinik.test`, `dokter2@klinik.test`,
`dokter3@klinik.test`, `dokter4@klinik.test`, `pendaftaran@klinik.test`,
`perawat@klinik.test`, `kasir@klinik.test`, `farmasi@klinik.test`,
`pemilik@klinik.test`. Login menampilkan tombol demo yang langsung masuk.

## 3. Pekerjaan terakhir yang sudah selesai

- **Tombol akun demo login** diperbaiki (bug scope Alpine `x-data`).
- **Panggil Berikutnya per poli** di `/antrean` (route `POST /antrean/berikutnya`,
  `QueueController@callNext`): tanpa filter → tombol per poli; dengan filter poli
  → tombol tunggal. Nomor antrean per poli + counter harian + prefix A/B/C/D.
- **Pembatasan antrean Dokter** (`QueueController@index`, scope server-side):
  dokter hanya melihat polinya + pasien yang memilihnya.
- **MySQL readiness**: `.env.production.example`, `mysql_target`,
  `php artisan db:copy`, `ProductionSeeder`, `ClinicMasterSeeder`,
  `scripts/preflight-production.sh`, `docs/DEPLOY-MYSQL.md`.
- **Halaman TV** `/antrean/display` tanpa menu, auto-refresh 20s, kontrol
  terpisah `/antrean`. `php artisan view:clear` dipakai.

## 4. PEKERJAAN BELUM SELESAI — titik lanjut

### 4.1 Pembatasan data Dokter lintas modul (SEDANG BERJALAN, BELUM SELESAI)

Trait `app/Support/DoctorDataScope.php` sudah dibuat dengan helper:
`doctorRestricted()`, `scopedDoctor()`, `scopePatientRecords()`,
`scopeVisitRecords()`, `scopeViaVisit()`, `ensureDoctorOwns()`.

Yang SUDAH diterapkan:
- `app/Http/Controllers/QueueController.php` — antrean Dokter.
- `app/Http/Controllers/PatientController.php` — `use DoctorDataScope`; scope
  daftar pasien + statistik + `search`; `ensureDoctorOwns()` di show/edit/
  update/destroy/restore; `show` memuat kunjungan/RME/tagihan hanya milik dokter.

Yang **BELUM** diterapkan (rekomendasi berikutnya, trait siap pakai):
- `app/Http/Controllers/MedicalRecordController.php` → scopeVisitRecords pada
  index + statistik; `ensureDoctorOwns($visit)` di show/edit/update.
- `app/Http/Controllers/PrescriptionController.php` → scopeViaVisit pada index +
  statistik; `ensureDoctorOwns($prescription)` di show/pdf/updateStatus; guard
  create/store sudah ada `auth()->user()->doctor`, perlu denial bila dokter
  tanpa profil; `create` selectedVisit perlu pengecekan.
- `app/Http/Controllers/SupportingRequestController.php` → scopeViaVisit;
  `ensureDoctorOwns($supporting)` di show/attachment/update; selectedVisit;
  denial bila dokter tanpa profil.
- `app/Http/Controllers/VitalSignController.php` → `ensureDoctorOwns($visit)`.
- `app/Http/Controllers/ProcedureController.php` → scopeVisitRecords pada index;
  `ensureDoctorOwns($visit)` / `ensureDoctorOwns($procedure)`.

Backup controller sebelum edit:
`~/Documents/OpenCode-Rulldev-ZettBOT/backups/20261204-134322-sim-klinik-mysql-ready/scoping-modul-151940/`.

Catatan: `VisitPolicy::update` saat ini `queues.manage || medical-records.update`,
dan peran `dokter` punya `medical-records.update`. Pembatasan ini **tambahan**
di controller, bukan mengubah policy. Peran lain tidak terpengaruh.

### 4.2 Repo tambahan yang diminta
- `sim-klinik-laravel` (MySQL prototipe terpisah, lebih kecil) **tidak**
  disentuh; dianggap bukan target.

## 5. Perintah verifikasi

```bash
cd ~/Projects/sim-klinik
php artisan test
php artisan view:clear
php artisan migrate:status
# MySQL parity
MYSQL_HOST=127.0.0.1 MYSQL_PORT=3307 MYSQL_DATABASE=sim_klinik_test \
MYSQL_USERNAME=root MYSQL_PASSWORD=... bash scripts/test-on-mysql.sh
bash scripts/preflight-production.sh
```

## 6. Batasan & keamanan

- **Jangan commit**: `.env`, secrets, `storage/app/private`, `database/*.sqlite`,
  lampiran medis. `.gitignore` sudah ditambahi.
- Data pasien di lokal bersifat **sintetis**; tidak ada data riil.
- Akun demo sandi `password` **hanya lokal**; ganti & hapus data demo sebelum
  produksi; pakai `ProductionSeeder`, bukan `db:seed` penuh.
- Belum ada integrasi vendor nyata (apotek/lab/radiologi/payment/BPJS),
  fitur fase lanjutan PRD, uji beban, uji penetrasi, uji restore produksi,
  atau deployment produksi.
- Klinik benar-benar berjalan hanya setelah pengisian master data, jadwal
  dokter, pengguna peran, akun admin, sandi aman, backup, HTTPS.

## 7. Register asumsi

- Kode poli prefix tetap 4 pemetaan + fallback huruf pertama.
- Koreksi status memakai perizinan Spatie; pembatasan dokter additive.
- Kebutuhan pengguna memakai akun dokter hanya untuk pasiennya sendiri.

## 8. Pertanyaan terbuka untuk agen berikutnya

- Apakah pembatasan data Dokter (§4.1) perlu diperluas juga ke Data Pasien
  penuh, Resep, Penunjang, RME di semua route, atau hanya modul di list?
- Apakah akun dokter boleh mengubah pasiennya, atau hanya melihat?
- Target repo GitHub nama/org + private/public bila push ke GitHub.

## 9. Lokasi artefak & laporan

- Laporan & changelog: `~/Documents/OpenCode-Rulldev-ZettBOT/`
- Backup: `~/Documents/OpenCode-Rulldev-ZettBOT/backups/...`
- Screenshot (tidak di-commit): `artifacts/screenshots/`
- Knowledge base: `~/.config/opencode/knowledge/`

## 10. Repo Git checkpoint

- **GitHub:** `https://github.com/sahruldualembang-sketch/sim-klinik`
  (private, branch `main`, remote `github`).
- **Local bare:** `origin` → `~/Projects/sim-klinik-origin.git`.
- Branch `main`. Commit checkpoint berisi kode, dokumentasi, `.gitignore`,
  `HANDOFF.md`. Tidak menyertakan secrets/data/runtime.

# SIM-Klinik — Panduan SQLite (lokal) → MySQL (hosting)

## 1. Prinsip

| Lingkungan | Database | Cara memilih |
|---|---|---|
| Development & testing | **SQLite** | `.env` → `DB_CONNECTION=sqlite` |
| Hosting / produksi | **MySQL** | `.env` produksi → `DB_CONNECTION=mysql` |

Tidak ada kode yang perlu diubah saat pindah ke hosting. Laravel membaca koneksi
dari `.env`. Seluruh migrasi dan test suite sudah diverifikasi berjalan di **dua**
driver.

Bukti yang sudah dijalankan (4 Desember 2026):

- `php artisan migrate --force` dengan `DB_CONNECTION=mysql` → 7 migrasi `DONE`
  di MySQL 8.4.13 (36 tabel InnoDB).
- Database uji dikosongkan, lalu `php artisan test` dengan env MySQL → **47 passed,
  185 assertions**, dan 36 tabel terbentuk di MySQL. Artinya test benar-benar
  berjalan di MySQL, bukan fallback ke SQLite.
- Test suite di SQLite → **47 passed, 185 assertions** (termasuk test regresi
  tombol akun demo, Panggil Berikutnya per poli, dan pembatasan antrean dokter).

## 2. Struktur proyek yang disiapkan

- `.env` — default SQLite untuk lokal.
- `.env.example` — template lokal, berisi catatan MySQL.
- `.env.production.example` — template produksi (MySQL, debug mati, HTTPS,
  session/cache/queue database, disk privat).
- `scripts/test-on-mysql.sh` — mengulang verifikasi test di MySQL.
- `scripts/preflight-production.sh` — pemeriksaan akhir sebelum go-live.
- `app/Console/Commands/CopyDatabase.php` — perintah `db:copy` untuk memindahkan
  data SQLite → MySQL.
- `database/seeders/ClinicMasterSeeder.php` — data master tanpa akun demo.
- `database/seeders/ProductionSeeder.php` — seeder produksi: peran + master +
  satu admin dari environment variable.

## 3. Pengembangan lokal (tetap SQLite)

```bash
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan serve --host=127.0.0.1 --port=8002
php artisan test
```

`phpunit.xml` sudah memaksa `DB_CONNECTION=sqlite` dengan `DB_DATABASE=:memory:`,
jadi test lokal tidak menyentuh data development.

## 4. Verifikasi parity MySQL (opsional, disarankan sebelum deploy)

Siapkan database uji dan kredensialnya, lalu:

```bash
MYSQL_HOST=127.0.0.1 \
MYSQL_PORT=3306 \
MYSQL_DATABASE=sim_klinik_test \
MYSQL_USERNAME=sim_klinik \
MYSQL_PASSWORD='...' \
bash scripts/test-on-mysql.sh
```

Script membuat database bila akun yang dipakai memiliki hak `CREATE DATABASE`, menjalankan migrasi,
lalu seluruh test suite. Gunakan `SKIP_CREATE_DB=1` bila database sudah ada.

## 5. Menyiapkan MySQL di hosting

### 5.1 Buat database dan user dengan hak minimum

```sql
CREATE DATABASE sim_klinik CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'sim_klinik'@'%' IDENTIFIED BY 'GANTI_DENGAN_KATA_SANDI_KUAT';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, DROP, INDEX, REFERENCES
  ON sim_klinik.* TO 'sim_klinik'@'%';
FLUSH PRIVILEGES;
```

Batasi akses hanya dari IP host aplikasi bila penyedia hosting mendukung.

### 5.2 Pasang `.env` produksi

```bash
cp .env.production.example .env
php artisan key:generate
```

Isi `APP_URL=https://domain-anda`, `DB_HOST`, `DB_DATABASE`, `DB_USERNAME`,
`DB_PASSWORD`, dan kredensial SMTP. **Jangan** commit `.env`.

### 5.3 Migrasi & seeder aman

```bash
php artisan migrate --force
php artisan storage:link
php artisan config:cache
php artisan route:cache
php artisan view:cache

ADMIN_EMAIL=admin@domain-anda \
ADMIN_PASSWORD='minimal-12-karakter-yang-kuat' \
ADMIN_NAME='Administrator Klinik' \
php artisan db:seed --class=ProductionSeeder --force
```

`ProductionSeeder` **tidak** membuat pasien/kunjungan/tagihan demo. Jangan
menjalankan `php artisan db:seed` tanpa `--class` di produksi, karena itu akan
memuat akun dan data demo dengan kata sandi `password`.

### 5.4 Memindahkan data lokal SQLite ke MySQL (opsional)

Gunakan ini hanya bila data development ingin dibawa ke hosting.

```bash
# Koneksi "sqlite" dibaca dari .env lokal, koneksi "mysql_target" dari
# variabel MYSQL_TARGET_* (lihat .env.example). Keduanya bisa dibeda-beda.
php artisan db:copy --from=sqlite --to=mysql_target --force
```

Perilaku `db:copy`:

- Menyalin seluruh tabel bisnis beserta ID dan timestamp aslinya.
- Melewati `migrations`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`,
  `failed_jobs` (daftar bisa diubah lewat `--skip=`).
- Menghapus isi tabel tujuan sebelum menyalin — **backup tujuan dulu**.
- Memeriksa jumlah baris per tabel dan gagal bila tidak cocok.
- Menonaktifkan foreign key check MySQL selama proses, lalu mengaktifkannya lagi.

Contoh tanpa konfirmasi interaktif dan skip tambahan:

```bash
php artisan db:copy --from=sqlite --to=mysql_target \
  --skip=migrations,sessions,cache,cache_locks,jobs,job_batches,failed_jobs,personal_access_tokens \
  --force
```

## 6. Pemeriksaan sebelum go-live

```bash
bash scripts/preflight-production.sh
php artisan migrate:status --pending
php artisan test        # hanya di lokal/staging, jangan di produksi dengan data nyata
```

Preflight memeriksa: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` HTTPS,
`APP_KEY` terisi, `DB_CONNECTION=mysql`, kredensial DB lengkap, direktori
writable, symlink storage, dan tidak ada migrasi tertunda.

## 7. Backup & restore

```bash
# MySQL
mysqldump -h<host> -P<port> -u<user> -p<pass> sim_klinik \
  --single-transaction --routines=true > backup-$(date +%F).sql

# Restore
mysql -h<host> -P<port> -u<user> -p<pass> sim_klinik < backup-2026-12-04.sql
```

Sertakan `storage/app/private` dalam backup karena berisi lampiran hasil lab dan
radiologi. Uji restore di staging sebelum produksi.

## 8. Catatan kompatibilitas

- Migrasi memakai Schema Builder Laravel — portabel di SQLite dan MySQL.
- Tidak ada `DB::raw`, collation khusus, atau query JSON yang bergantung pada
  satu driver.
- `utf8mb4` + `utf8mb4_unicode_ci` disarankan agar `LIKE` tetap
  case-insensitive seperti perilaku SQLite saat pencarian pasien.
- MySQL memaksa foreign key; SQLite juga aktif
  (`DB_FOREIGN_KEYS=true`). Urutan penghapusan di `db:copy` sudah menonaktifkan
  FK check sementara.

## 9. Status yang belum tersedia

- Koneksi ke vendor nyata (apotek/lab/radiologi/payment/BPJS) baru berupa
  pondasi API/webhook/log.
- Fase lanjutan PRD (reservasi online, notifikasi, BMHP, rawat inap,
  multi-cabang, portal pasien) belum diimplementasikan.
- Uji beban, uji penetrasi independen, dan uji restore produksi belum dilakukan.

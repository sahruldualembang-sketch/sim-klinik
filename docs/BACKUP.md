# Backup & Restore SIM-Klinik

Data rekam medis pasien tidak boleh hilang. Aplikasi ini membackup
**database** (SQLite/MySQL) dan **lampiran hasil lab/radiologi**
(`storage/app/private`) ke satu arsip ZIP.

## Yang di-backup

| Isi arsip | Keterangan |
|---|---|
| `database.sqlite` atau `database.sql` | Seluruh isi database (pasien, kunjungan, RME, resep, invoice, audit, …) |
| `storage-private/` | Lampiran hasil lab/radiologi yang tersimpan privat |

Arsip disimpan di `storage/app/backups/backup-YYYY-MM-DD_HHmmss.zip`.
Secara default 7 arsip terbaru dipertahankan; arsip yang lebih lama
dihapus otomatis.

## Menjalankan backup

```bash
# Sekali jalan (manual)
php artisan backup:run

# Tujuan dan retensi lain
php artisan backup:run --path=/mnt/backup-klinik --keep=30
```

## Backup otomatis (penjadwalan)

Perintah dijadwalkan setiap hari pukul **02:00 WIB** di
`routes/console.php`. Aktifkan di server produksi dengan satu baris cron:

```cron
* * * * * cd /path/ke/sim-klinik && php artisan schedule:run >> /dev/null 2>&1
```

Periksa jadwal terdaftar dengan `php artisan schedule:list` dan isi
folder `storage/app/backups/` keesokan harinya.

**Penting:** salin arsip backup ke lokasi di luar server (mis. hard disk
eksternal atau cloud) secara berkala. Backup yang hanya ada di server
yang sama tidak melindungi dari kerusakan disk/server.

## Restore

### MySQL

```bash
# 1. Ekstrak arsip, lalu import SQL-nya
unzip backup-2026-12-04_020000.zip -d /tmp/restore
mysql -h127.0.0.1 -u<user> -p sim_klinik < /tmp/restore/database.sql

# 2. Kembalikan lampiran
cp -r /tmp/restore/storage-private/* storage/app/private/

# 3. Bersihkan cache aplikasi
php artisan config:clear && php artisan cache:clear
```

### SQLite

```bash
# 1. Hentikan aplikasi (php artisan down), lalu ganti file database
cp /tmp/restore/database.sqlite database/database.sqlite

# 2. Kembalikan lampiran
cp -r /tmp/restore/storage-private/* storage/app/private/

# 3. Jalankan lagi
php artisan up
```

## Uji restore (wajib sebelum go-live dan berkala)

Jangan percaya backup yang belum pernah di-restore. Prosedur uji:

```bash
# MySQL: restore ke database percobaan, lalu bandingkan jumlah baris
mysql -h127.0.0.1 -uroot -e "CREATE DATABASE sim_klinik_restore;"
mysql -h127.0.0.1 -uroot sim_klinik_restore < /tmp/restore/database.sql
mysql -h127.0.0.1 -uroot -e "SELECT COUNT(*) FROM sim_klinik_restore.users; SELECT COUNT(*) FROM sim_klinik_restore.visits;"
```

Bandingkan angka tersebut dengan database produksi. Bila sama, backup
dinyatakan valid. Uji ini terakhir dilakukan 2026-12-04 pada database
`sim_klinik` (lihat laporan Gelombang 1).

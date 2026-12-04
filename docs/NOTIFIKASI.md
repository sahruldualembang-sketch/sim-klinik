# Notifikasi Pasien

SIM-Klinik mengirim dua jenis notifikasi ke nomor HP pasien:

1. **Pengingat jadwal kontrol** — dikirim otomatis setiap hari pukul
   07:00 WIB kepada pasien yang `follow_up_date`-nya jatuh besok
   (`php artisan notify:control-reminders`, dijadwalkan di
   `routes/console.php`). Pasien tanpa nomor HP dilewati dan dihitung
   sebagai gagal di laporan command.
2. **Panggilan antrean** — `NotificationService::notifyPatientCalled()`
   mengirim "nomor antrean Anda dipanggil" saat petugas memanggil antrean
   (di-hook ke `QueueController`).

## Channel

Diatur lewat `NOTIFY_CHANNEL` (lihat `config/notifications.php`):

| Channel | Perilaku |
|---|---|
| `log` (default) | Pesan hanya ditulis ke log aplikasi. Aman untuk pengembangan & testing; tidak ada biaya dan tidak ada pengiriman nyata. |
| `whatsapp_webhook` | POST JSON `{phone, message}` ke `NOTIFY_WA_WEBHOOK_URL`, dengan header `Authorization: Bearer <NOTIFY_WA_TOKEN>` bila token diisi. Gagal kirim (timeout, HTTP non-2xx, URL kosong) hanya dicatat di log dan mengembalikan `false` — tidak pernah melempar exception ke pemanggil. |

Tidak ada provider berbayar yang di-hardcode. Semua kredensial dibiarkan
kosong secara default dan diisi lewat `.env` di server.

## Cara colok provider WhatsApp (contoh: Fonnte / Wablas)

Provider WhatsApp pada umumnya menyediakan endpoint HTTP untuk mengirim
pesan. Arahkan webhook klinik ke endpoint mereka:

```env
NOTIFY_CHANNEL=whatsapp_webhook
NOTIFY_WA_WEBHOOK_URL=https://api.fonnte.com/send
NOTIFY_WA_TOKEN=<token dari dashboard provider>
```

**Catatan:** format JSON yang dikirim aplikasi adalah
`{"phone": "0812...", "message": "..."}`. Bila endpoint provider memakai
nama field atau struktur berbeda (misalnya `target`/`message`, atau
memerlukan `countryCode`), pasang adapter kecil di sisi klinik — misalnya
sebuah endpoint webhook perantara yang menerjemahkan format di atas ke
format provider — jangan mengubah `NotificationService` untuk satu
provider tertentu. Uji dulu dengan satu nomor HP sebelum mengaktifkan
untuk semua pasien.

## Uji manual

```bash
php artisan notify:control-reminders   # kirim pengingat kontrol besok
php artisan tinker
>>> app(App\Services\NotificationService::class)->send('081200000001', 'Tes notifikasi')
```

Dengan channel `log`, pesan tampil di `storage/logs/laravel.log`.

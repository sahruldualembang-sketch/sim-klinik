<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Channel notifikasi pasien
    |--------------------------------------------------------------------------
    |
    | 'log'             : pesan hanya ditulis ke log aplikasi (default, aman
    |                     untuk pengembangan & testing).
    | 'whatsapp_webhook': kirim POST JSON {phone, message} ke endpoint
    |                     webhook WhatsApp yang dikonfigurasi di bawah.
    |                     Endpoint + token diisi sendiri oleh klinik;
    |                     tidak ada provider berbayar yang di-hardcode.
    |
    */
    'channel' => env('NOTIFY_CHANNEL', 'log'),

    'whatsapp' => [
        'webhook_url' => env('NOTIFY_WA_WEBHOOK_URL'),
        'token' => env('NOTIFY_WA_TOKEN'),
        'timeout' => 10,
    ],
];

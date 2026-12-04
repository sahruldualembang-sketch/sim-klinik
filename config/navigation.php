<?php

return [
    [
        'label' => 'Menu',
        'items' => [
            ['label' => 'Dashboard', 'route' => 'dashboard', 'icon' => 'dashboard', 'permission' => 'dashboard.view', 'match' => 'dashboard'],
            ['label' => 'Pendaftaran', 'route' => 'registrations.index', 'icon' => 'user-plus', 'permission' => 'registrations.view', 'match' => 'registrations.*'],
            ['label' => 'Antrean', 'route' => 'queues.index', 'icon' => 'queue', 'permission' => 'queues.view', 'match' => 'queues.index'],
            ['label' => 'Data Pasien', 'route' => 'patients.index', 'icon' => 'users', 'permission' => 'patients.view', 'match' => 'patients.*'],
            ['label' => 'Jadwal Dokter', 'route' => 'schedules.index', 'icon' => 'calendar', 'permission' => 'schedules.view', 'match' => 'schedules.*'],
        ],
    ],
    [
        'label' => 'Pelayanan',
        'items' => [
            ['label' => 'Rekam Medis', 'route' => 'medical-records.index', 'icon' => 'clipboard', 'permission' => 'medical-records.view', 'match' => 'medical-records.*'],
            ['label' => 'Jadwal Kontrol', 'route' => 'control.index', 'icon' => 'calendar-check', 'permission' => 'medical-records.view', 'match' => 'control.index'],
            ['label' => 'Pemeriksaan & Tindakan', 'route' => 'procedures.index', 'icon' => 'stethoscope', 'permission' => 'procedures.view', 'match' => 'procedures.*'],
            ['label' => 'Resep', 'route' => 'prescriptions.index', 'icon' => 'pill', 'permission' => 'prescriptions.view', 'match' => 'prescriptions.*'],
            ['label' => 'Laboratorium', 'route' => 'supporting.index', 'icon' => 'flask', 'permission' => 'supporting.view', 'match' => 'supporting.*', 'params' => ['type' => 'lab'], 'type' => 'lab'],
            ['label' => 'Radiologi', 'route' => 'supporting.index', 'icon' => 'scan', 'permission' => 'supporting.view', 'match' => 'supporting.*', 'params' => ['type' => 'radiologi'], 'type' => 'radiologi'],
        ],
    ],
    [
        'label' => 'Keuangan',
        'items' => [
            ['label' => 'Kasir', 'route' => 'cashier.index', 'icon' => 'wallet', 'permission' => 'invoices.view', 'match' => 'cashier.*'],
            ['label' => 'Laporan', 'route' => 'reports.index', 'icon' => 'chart', 'permission' => 'reports.view', 'match' => 'reports.*'],
        ],
    ],
    [
        'label' => 'Sistem',
        'items' => [
            ['label' => 'Integrasi', 'route' => 'integrations.index', 'icon' => 'plug', 'permission' => 'integrations.view', 'match' => 'integrations.*'],
            ['label' => 'Pengguna & Hak Akses', 'route' => 'users.index', 'icon' => 'shield', 'permission' => 'users.view', 'match' => 'users.*'],
            ['label' => 'Audit Aktivitas', 'route' => 'audit.index', 'icon' => 'activity', 'permission' => 'audit.view', 'match' => 'audit.*'],
            ['label' => 'Pengaturan', 'route' => 'settings.edit', 'icon' => 'settings', 'permission' => 'settings.view', 'match' => 'settings.*'],
        ],
    ],
];

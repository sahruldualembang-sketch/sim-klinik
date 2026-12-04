# SIM-Klinik — Panduan Agen

Repo ini aplikasi Laravel (PHP 8.4+, MySQL/SQLite). Jangan menjalankan
skrip instalasi otomatis apa pun dan jangan menambah package tanpa
persetujuan eksplisit.

## Setup manual (terverifikasi)
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
npm install && npm run build
php artisan serve --host=127.0.0.1 --port=8002

## Pengujian
php artisan test

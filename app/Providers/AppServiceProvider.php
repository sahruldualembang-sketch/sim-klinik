<?php

namespace App\Providers;

use App\Models\Patient;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Carbon::setLocale('id');

        // Arsip pasien tetap dapat dibuka agar riwayat kunjungan dan rekam medis
        // tidak kehilangan identitas pasien. Daftar utama tetap menyembunyikannya.
        Route::bind('patient', fn (string $value) => Patient::query()->withTrashed()->findOrFail($value));

        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        Event::listen(Login::class, function (Login $event) {
            activity('autentikasi')
                ->causedBy($event->user)
                ->withProperties([
                    'ip' => request()->ip(),
                    'user_agent' => substr((string) request()->userAgent(), 0, 250),
                ])
                ->event('login')
                ->log('Login ke aplikasi');
        });

        Event::listen(Logout::class, function (Logout $event) {
            if ($event->user) {
                activity('autentikasi')
                    ->causedBy($event->user)
                    ->withProperties(['ip' => request()->ip()])
                    ->event('logout')
                    ->log('Logout dari aplikasi');
            }
        });

        Event::listen(Failed::class, function (Failed $event) {
            activity('autentikasi')
                ->withProperties([
                    'email' => $event->credentials['email'] ?? null,
                    'ip' => request()->ip(),
                ])
                ->event('login-failed')
                ->log('Percobaan login gagal');
        });
    }
}

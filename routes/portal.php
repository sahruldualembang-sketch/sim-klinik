<?php

use App\Http\Controllers\PortalController;
use Illuminate\Support\Facades\Route;

// Portal reservasi online publik — tanpa login.
// Daftar antrean dibuat sebagai kunjungan berstatus menunggu; kuota dokter
// dicek di sisi server (QueueService), sama seperti pendaftaran loket.
Route::get('reservasi', [PortalController::class, 'create'])->name('portal.create');
Route::get('reservasi/jadwal', [PortalController::class, 'schedule'])->middleware('throttle:60,1')->name('portal.schedule');
Route::post('reservasi', [PortalController::class, 'store'])->middleware('throttle:10,1')->name('portal.store');
Route::post('reservasi/cek', [PortalController::class, 'lookup'])->middleware('throttle:20,1')->name('portal.lookup');
Route::get('reservasi/konfirmasi', [PortalController::class, 'confirmation'])->name('portal.confirmation');
Route::get('reservasi/status/{visit}', [PortalController::class, 'status'])->middleware(['signed', 'throttle:60,1'])->name('portal.status');
Route::get('reservasi/bukti/{visit}', [PortalController::class, 'ticket'])->middleware(['signed', 'throttle:60,1'])->name('portal.ticket');

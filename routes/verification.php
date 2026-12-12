<?php

use App\Http\Controllers\PrescriptionVerificationController;
use Illuminate\Support\Facades\Route;

// Verifikasi keaslian resep — halaman publik tanpa login, hanya bisa dibuka
// lewat URL bertanda tangan (signed URL) yang tercetak sebagai QR di PDF resep.
Route::get('verifikasi-resep/{prescription}', [PrescriptionVerificationController::class, 'show'])
    ->middleware(['signed', 'throttle:60,1'])->name('prescriptions.verify');

<?php

use App\Http\Controllers\BidangController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\PencairanController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RekeningController;
use App\Http\Controllers\RkaController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::middleware('role:admin')->group(function () {
        Route::resource('bidang', BidangController::class)->except(['show']);
        Route::resource('anggaran', RekeningController::class)->except(['show'])
            ->parameters(['anggaran' => 'rekening']);

        Route::get('data-rka', RkaController::class)->name('rka.index');

        Route::get('pencairan/create', [PencairanController::class, 'create'])->name('pencairan.create');
        Route::post('pencairan', [PencairanController::class, 'store'])->name('pencairan.store');
    });

    Route::get('pencairan', [PencairanController::class, 'index'])->name('pencairan.index');
    Route::get('pencairan/{pencairan}', [PencairanController::class, 'show'])->name('pencairan.show');

    Route::post('pencairan/{pencairan}/verifikasi', [PencairanController::class, 'verifikasi'])
        ->middleware('role:bendahara')->name('pencairan.verifikasi');
    Route::post('pencairan/{pencairan}/setujui', [PencairanController::class, 'setujui'])
        ->middleware('role:kepala_dinas')->name('pencairan.setujui');
    Route::post('pencairan/{pencairan}/tolak', [PencairanController::class, 'tolak'])
        ->middleware('role:kepala_dinas')->name('pencairan.tolak');
    Route::post('pencairan/{pencairan}/cairkan', [PencairanController::class, 'cairkan'])
        ->middleware('role:bendahara')->name('pencairan.cairkan');

    Route::get('laporan', [LaporanController::class, 'index'])->name('laporan.index');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
});

require __DIR__.'/auth.php';

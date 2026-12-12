<?php

use App\Http\Controllers\Api\V1\BimbinganAkademikController;
use App\Http\Controllers\Api\V1\BimbinganSkripsiController;
use App\Http\Controllers\Api\V1\DokumenSkripsiController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')
    ->name('api.v1.')
    ->middleware(['api.token', 'throttle:120,1'])
    ->group(function (): void {
        Route::get('/bimbingan-akademik', [BimbinganAkademikController::class, 'index'])
            ->name('bimbingan-akademik.index');
        Route::get('/bimbingan-akademik/{konsultasiAkademik}', [BimbinganAkademikController::class, 'show'])
            ->name('bimbingan-akademik.show');

        Route::get('/bimbingan-skripsi', [BimbinganSkripsiController::class, 'index'])
            ->name('bimbingan-skripsi.index');
        Route::get('/bimbingan-skripsi/{skripsiDokumen}', [BimbinganSkripsiController::class, 'show'])
            ->name('bimbingan-skripsi.show');

        Route::get('/dokumen-skripsi', [DokumenSkripsiController::class, 'index'])
            ->name('dokumen-skripsi.index');
        Route::get('/dokumen-skripsi/{skripsiDokumen}', [DokumenSkripsiController::class, 'show'])
            ->name('dokumen-skripsi.show');
        Route::get('/dokumen-skripsi/{skripsiDokumen}/download', [DokumenSkripsiController::class, 'download'])
            ->name('dokumen-skripsi.download');
        Route::get('/dokumen-skripsi/{skripsiDokumen}/preview', [DokumenSkripsiController::class, 'preview'])
            ->name('dokumen-skripsi.preview');
    });
